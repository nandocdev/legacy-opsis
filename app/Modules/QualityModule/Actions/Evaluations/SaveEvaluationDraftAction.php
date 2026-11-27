<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Actions\Forms\DetermineClassificationAction;
use App\Modules\QualityModule\DTOs\CriterionScoreInput;
use App\Modules\QualityModule\DTOs\FindingInput;
use App\Modules\QualityModule\Enums\EvaluationAnswer;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationRedFlag;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use App\Modules\QualityModule\Services\QualityScoringService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class SaveEvaluationDraftAction
{
    public function __construct(
        private readonly QualityScoringService $scoring,
        private readonly DetermineClassificationAction $classify,
    ) {}

    /**
     * @param  array<string, array{respuesta: string, comentario?: string|null, evidencia?: string|null}>  $answers
     * @param  array<int, string>  $redFlagIds
     */
    public function execute(
        Evaluation $evaluation,
        array $answers,
        array $redFlagIds = [],
        ?string $callobs = null,
        bool $requireComplete = false,
        ?int $actorId = null,
    ): Evaluation {
        return DB::transaction(function () use ($evaluation, $answers, $redFlagIds, $callobs, $requireComplete, $actorId) {
            $locked = Evaluation::withTrashed()->lockForUpdate()->findOrFail($evaluation->id);

            if ($locked->trashed() || ! $locked->status->isEditable()) {
                throw new DomainException('La evaluación no está en un estado editable.');
            }

            if ($actorId !== null && $locked->evaluation_purpose === EvaluationPurpose::Operational) {
                $actor = User::findOrFail($actorId);
                Gate::forUser($actor)->authorize('evaluate', $locked);
            }

            $formVersion = FormVersion::with(['sections.criteria.criteriaVersion', 'classifications', 'redFlags'])
                ->findOrFail($locked->form_version_id);

            if (! $formVersion->isValidForExistingEvaluations()) {
                throw new InvalidArgumentException('La versión del formulario no es válida para una evaluación existente.');
            }

            $formVersion->freezePartialCreditPercentage();

            $criteria = $formVersion->sections->flatMap->criteria->keyBy('criteria_version_id');
            $sectionWeights = $formVersion->sections
                ->flatMap(fn ($section) => $section->criteria->mapWithKeys(
                    fn (FormCriterion $criterion) => [$criterion->criteria_version_id => $section->effectiveWeight()],
                ))
                ->all();

            if ($criteria->isEmpty()) {
                throw new InvalidArgumentException('El formulario no tiene criterios.');
            }

            if ($requireComplete) {
                $missing = $criteria->keys()->diff(array_keys($answers));

                if ($missing->isNotEmpty()) {
                    throw new InvalidArgumentException('Debe responder todos los criterios antes de finalizar.');
                }
            }

            $scoreInputs = [];
            $scoreRows = [];

            foreach ($answers as $criteriaVersionId => $answerData) {
                /** @var FormCriterion|null $criterion */
                $criterion = $criteria->get($criteriaVersionId);

                if ($criterion === null) {
                    throw new InvalidArgumentException("El criterio {$criteriaVersionId} no pertenece al formulario.");
                }

                $answer = EvaluationAnswer::from($answerData['respuesta']);
                $weight = $criterion->effectiveWeight();
                $sectionWeight = $sectionWeights[$criterion->criteria_version_id] ?? 1;
                $partialCreditPercentage = $formVersion->effectivePartialCreditPercentage();

                if ($answer === EvaluationAnswer::NoAplica && ! $criterion->allow_no_aplica) {
                    throw new InvalidArgumentException('Este criterio no permite No aplica.');
                }

                $comment = $answerData['comentario'] ?? null;
                $evidence = $answerData['evidencia'] ?? null;

                if ($requireComplete && $criterion->comments_required && blank($comment)) {
                    throw new InvalidArgumentException("El criterio {$criterion->criteriaVersion?->criterio_text} requiere comentario.");
                }

                if ($requireComplete && $criterion->evidence_required && blank($evidence)) {
                    throw new InvalidArgumentException("El criterio {$criterion->criteriaVersion?->criterio_text} requiere evidencia.");
                }

                $scoreInputs[] = new CriterionScoreInput($weight, $answer, $sectionWeight);
                $scoreRows[] = [
                    'id' => (string) Str::ulid(),
                    'evaluation_id' => $locked->id,
                    'criteria_version_id' => $criterion->criteria_version_id,
                    'criterio_text' => Str::limit($criterion->criteriaVersion?->criterio_text ?? '', 250),
                    'respuesta' => $answer->value,
                    'peso' => $weight,
                    'es_aplicable' => $answer->isApplicable(),
                    'puntaje_obtenido' => (int) round($weight * $answer->factor($partialCreditPercentage)),
                    'comentario' => $comment,
                    'evidencia' => $evidence,
                ];
            }

            $catalog = RedFlagCriteria::whereIn('id', $redFlagIds)->get()->keyBy('id');
            $findingInputs = [];
            $findingRows = [];

            foreach ($redFlagIds as $redFlagId) {
                $redFlag = $catalog->get($redFlagId);

                if ($redFlag === null) {
                    throw new InvalidArgumentException("Hallazgo crítico no encontrado: {$redFlagId}");
                }

                if (! $formVersion->redFlags->contains('red_flag_criteria_id', $redFlagId)) {
                    throw new InvalidArgumentException('El hallazgo no aplica al formulario seleccionado.');
                }

                $impact = $redFlag->impact_type instanceof FindingImpact
                    ? $redFlag->impact_type
                    : (FindingImpact::tryFrom((string) $redFlag->impact_type) ?? FindingImpact::Penalty);
                $value = (int) ($redFlag->impact_value ?? $redFlag->perdida);

                $findingInputs[] = new FindingInput($impact, $value);
                $findingRows[] = [
                    'id' => (string) Str::ulid(),
                    'evaluation_id' => $locked->id,
                    'red_flag_criteria_id' => $redFlag->id,
                    'impact_type' => $impact->value,
                    'impact_value' => $value,
                    'penalty_applied' => $impact === FindingImpact::Penalty ? $value : 0,
                ];
            }

            $result = $this->scoring->calculate(
                $scoreInputs,
                $findingInputs,
                $formVersion->effectivePartialCreditPercentage(),
            );

            $locked->update([
                'score' => $result->scoreFinal,
                'score_base' => $result->scoreBase,
                'score_final' => $result->scoreFinal,
                'max_score_applicable' => $result->maxScoreApplicable,
                'classification' => $this->classify
                    ->execute($formVersion->classifications, $result->scoreFinal)
                    ?->label,
                'callobs' => $callobs,
                'has_redflag' => $findingRows !== [],
            ]);

            EvaluationScore::where('evaluation_id', $locked->id)->delete();
            EvaluationRedFlag::where('evaluation_id', $locked->id)->delete();

            if ($scoreRows !== []) {
                EvaluationScore::insert($scoreRows);
            }

            if ($findingRows !== []) {
                EvaluationRedFlag::insert($findingRows);
            }

            return $locked->refresh();
        });
    }
}
