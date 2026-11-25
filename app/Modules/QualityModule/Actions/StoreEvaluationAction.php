<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\CreateEvaluationDTO;
use App\Modules\QualityModule\DTOs\CriterionScoreInput;
use App\Modules\QualityModule\DTOs\FindingInput;
use App\Modules\QualityModule\Enums\EvaluationAnswer;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Enums\QualityRole;
use App\Modules\QualityModule\Events\EvaluationCreated;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationRedFlag;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use App\Modules\QualityModule\Services\QualityScoringService;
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

                $weight = (int) ($score['peso'] ?? $version->puntaje);
                $answer = $this->resolveAnswer($score, $weight);

                $scoreInputs[] = new CriterionScoreInput($weight, $answer);
                $scoreRows[] = [
                    'id' => (string) Str::ulid(),
                    'evaluation_id' => null, // se completa tras crear la evaluación
                    'criteria_version_id' => $version->id,
                    'respuesta' => $answer->value,
                    'peso' => $weight,
                    'es_aplicable' => $answer->isApplicable(),
                    'puntaje_obtenido' => (int) round($weight * $answer->factor()),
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

            $evaluator = User::find($dto->evaluator_id);
            $status = EvaluationStatus::Activa->value;

            if ($evaluator && $evaluator->hasRole(QualityRole::Evaluator->value)) {
                $status = EvaluationStatus::PendienteCalibracion->value;
            }

            $evaluation = Evaluation::create([
                'queue_id' => $dto->queue_id,
                'employee_id' => $dto->employee_id,
                'evaluator_id' => $dto->evaluator_id,
                'call_record_id' => $dto->call_record_id,
                'dtcall' => $dto->dtcall,
                'tmcall' => $dto->tmcall,
                'dteval' => $dto->dteval ?? now()->toDateString(),
                'tmeval' => $dto->tmeval ?? now()->toTimeString(),
                'score' => $result->scoreFinal,
                'score_base' => $result->scoreBase,
                'score_final' => $result->scoreFinal,
                'max_score_applicable' => $result->maxScoreApplicable,
                'callobs' => $dto->callobs,
                'has_redflag' => ! empty($dto->red_flags),
                'status' => $status,
            ]);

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
