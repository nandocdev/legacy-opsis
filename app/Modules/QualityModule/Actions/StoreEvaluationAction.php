<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions;

use App\Modules\QualityModule\DTOs\CreateEvaluationDTO;
use App\Modules\QualityModule\DTOs\CriterionScoreInput;
use App\Modules\QualityModule\DTOs\FindingInput;
use App\Modules\QualityModule\Enums\EvaluationAnswer;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Events\EvaluationCreated;
use App\Modules\QualityModule\Exceptions\EvaluationAlreadyExistsException;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationRedFlag;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use App\Modules\QualityModule\Services\QualityScoringService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class StoreEvaluationAction
{
    public function __construct(
        private readonly QualityScoringService $scoring,
    ) {}

    public function execute(CreateEvaluationDTO $dto): Evaluation
    {
        return DB::transaction(function () use ($dto) {
            $this->guardAgainstDuplicateCallRecord($dto);

            $formVersion = $this->resolveFormVersion($dto->form_version_id);
            $formCriteria = $this->criteriaForForm($formVersion);

            $versions = CriteriaVersion::whereIn(
                'id',
                collect($dto->scores)->pluck('criteria_version_id')->all(),
            )->get()->keyBy('id');

            $scoreInputs = [];
            $scoreRows = [];

            foreach ($dto->scores as $score) {
                $version = $versions->get($score['criteria_version_id']);

                if (! $version) {
                    throw new InvalidArgumentException(
                        "Criterio no encontrado: {$score['criteria_version_id']}",
                    );
                }

                $formCriterion = $formCriteria->get($version->id);

                if ($formVersion !== null && $formCriterion === null) {
                    throw new InvalidArgumentException(
                        "El criterio {$version->id} no pertenece a la versión del formulario seleccionada.",
                    );
                }

                $weight = $formCriterion?->effectiveWeight()
                    ?? (int) ($score['peso'] ?? $version->puntaje);

                $answer = $this->resolveAnswer($score, $weight);

                if ($answer === EvaluationAnswer::NoAplica && $formCriterion !== null && ! $formCriterion->allow_no_aplica) {
                    throw new InvalidArgumentException(
                        "El criterio {$version->id} no permite la respuesta No aplica.",
                    );
                }

                $comentario = $score['comentario'] ?? null;
                $evidencia = $score['evidencia'] ?? null;

                if ($formCriterion?->comments_required && blank($comentario)) {
                    throw new InvalidArgumentException(
                        "El criterio {$version->id} requiere comentario.",
                    );
                }

                if ($formCriterion?->evidence_required && blank($evidencia)) {
                    throw new InvalidArgumentException(
                        "El criterio {$version->id} requiere evidencia.",
                    );
                }

                $scoreInputs[] = new CriterionScoreInput($weight, $answer);
                $scoreRows[] = [
                    'id' => (string) Str::ulid(),
                    'evaluation_id' => null, // se completa tras crear la evaluación
                    'criteria_version_id' => $version->id,
                    'criterio_text' => Str::limit($version->criterio_text, 250),
                    'respuesta' => $answer->value,
                    'peso' => $weight,
                    'es_aplicable' => $answer->isApplicable(),
                    'puntaje_obtenido' => (int) round($weight * $answer->factor()),
                    'comentario' => $comentario,
                    'evidencia' => $evidencia,
                ];
            }

            $catalog = RedFlagCriteria::whereIn(
                'id',
                collect($dto->red_flags)->pluck('red_flag_criteria_id')->all(),
            )->get()->keyBy('id');

            $findingInputs = [];
            $findingRows = [];

            foreach ($dto->red_flags as $redFlag) {
                $criteria = $catalog->get($redFlag['red_flag_criteria_id']);

                if (! $criteria) {
                    throw new InvalidArgumentException(
                        "Hallazgo crítico no encontrado: {$redFlag['red_flag_criteria_id']}",
                    );
                }

                if ($formVersion !== null && ! $this->formAllowsRedFlag($formVersion, $criteria->id)) {
                    throw new InvalidArgumentException(
                        "El hallazgo {$criteria->id} no aplica al formulario seleccionado.",
                    );
                }

                $impact = $criteria->impact_type instanceof FindingImpact
                    ? $criteria->impact_type
                    : (FindingImpact::tryFrom((string) $criteria->impact_type) ?? FindingImpact::Penalty);
                $value = (int) ($criteria->impact_value ?? $criteria->perdida);

                $findingInputs[] = new FindingInput($impact, $value);
                $findingRows[] = [
                    'id' => (string) Str::ulid(),
                    'evaluation_id' => null,
                    'red_flag_criteria_id' => $criteria->id,
                    'impact_type' => $impact->value,
                    'impact_value' => $value,
                    'penalty_applied' => $impact === FindingImpact::Penalty ? $value : 0,
                ];
            }

            $result = $this->scoring->calculate($scoreInputs, $findingInputs);

            try {
                $evaluation = Evaluation::create([
                    'queue_id' => $dto->queue_id,
                    'call_record_id' => $dto->call_record_id,
                    'form_version_id' => $formVersion?->id,
                    'evaluation_purpose' => EvaluationPurpose::Operational,
                    'employee_id' => $dto->employee_id,
                    'evaluator_id' => $dto->evaluator_id,
                    'dtcall' => $dto->dtcall,
                    'tmcall' => $dto->tmcall,
                    'dteval' => $dto->dteval ?? now()->toDateString(),
                    'tmeval' => $dto->tmeval ?? now()->toTimeString(),
                    'score' => $result->scoreFinal,
                    'score_base' => $result->scoreBase,
                    'score_final' => $result->scoreFinal,
                    'max_score_applicable' => $result->maxScoreApplicable,
                    'classification' => $formVersion !== null
                        ? $this->classify($formVersion->classifications, $result->scoreFinal)
                        : null,
                    'callobs' => $dto->callobs,
                    'has_redflag' => ! empty($dto->red_flags),
                    'status' => EvaluationStatus::Completed,
                    'assigned_to' => $dto->evaluator_id,
                ]);
            } catch (QueryException $exception) {
                if (str_contains($exception->getMessage(), 'quality_evaluations_active_operational_call_unique')) {
                    throw EvaluationAlreadyExistsException::forCallRecord((int) $dto->call_record_id);
                }

                throw $exception;
            }

            if ($scoreRows !== []) {
                foreach ($scoreRows as &$row) {
                    $row['evaluation_id'] = $evaluation->id;
                }

                EvaluationScore::insert($scoreRows);
            }

            if ($findingRows !== []) {
                foreach ($findingRows as &$row) {
                    $row['evaluation_id'] = $evaluation->id;
                }

                EvaluationRedFlag::insert($findingRows);
            }

            EvaluationCreated::dispatch($evaluation);

            return $evaluation;
        });
    }

    private function guardAgainstDuplicateCallRecord(CreateEvaluationDTO $dto): void
    {
        if ($dto->call_record_id === null) {
            return;
        }

        $exists = Evaluation::where('call_record_id', $dto->call_record_id)
            ->where('evaluation_purpose', EvaluationPurpose::Operational->value)
            ->where('status', '!=', EvaluationStatus::Voided->value)
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            throw EvaluationAlreadyExistsException::forCallRecord($dto->call_record_id);
        }
    }

    private function resolveFormVersion(?string $formVersionId): ?FormVersion
    {
        if ($formVersionId === null) {
            return null;
        }

        $formVersion = FormVersion::with(['classifications', 'redFlags', 'sections.criteria.criteriaVersion'])
            ->findOrFail($formVersionId);

        if (! $formVersion->isPublished()) {
            throw new InvalidArgumentException('Solo se puede evaluar con una versión publicada del formulario.');
        }

        return $formVersion;
    }

    /**
     * @return Collection<string, FormCriterion>
     */
    private function criteriaForForm(?FormVersion $formVersion): Collection
    {
        if ($formVersion === null) {
            return collect();
        }

        return $formVersion->sections
            ->flatMap->criteria
            ->keyBy('criteria_version_id');
    }

    private function formAllowsRedFlag(FormVersion $formVersion, string $redFlagId): bool
    {
        return $formVersion->redFlags->contains('red_flag_criteria_id', $redFlagId);
    }

    /**
     * @param  Collection<int, FormClassification>  $classifications
     */
    private function classify(Collection $classifications, int $score): ?string
    {
        return $classifications
            ->first(fn (FormClassification $classification) => $score >= $classification->min_score
                && $score <= $classification->max_score)
            ?->label;
    }

    /**
     * Resuelve la respuesta desde el nuevo contrato o desde el contrato legacy
     * basado solo en puntos obtenidos.
     *
     * @param  array{criteria_version_id: string, respuesta?: string, puntaje?: int, peso?: int}  $score
     */
    private function resolveAnswer(array $score, int $weight): EvaluationAnswer
    {
        if (isset($score['respuesta'])) {
            return EvaluationAnswer::from($score['respuesta']);
        }

        $points = (int) ($score['puntaje'] ?? 0);

        if ($weight > 0 && $points >= $weight) {
            return EvaluationAnswer::Cumple;
        }

        return $points > 0 ? EvaluationAnswer::Parcial : EvaluationAnswer::NoCumple;
    }
}
