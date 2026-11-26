<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\EvaluationAnswer;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Exceptions\CalibrationComparisonNotAvailableException;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\FormCriterion;
use Illuminate\Support\Collection;

final class BuildCalibrationComparisonAction
{
    /**
     * @return array<string, mixed>
     */
    public function execute(CalibrationSession $session): array
    {
        $session = CalibrationSession::with([
            'employee.team',
            'queue',
            'formVersion.form',
            'formVersion.sections.criteria.criteriaVersion.criteria',
            'formVersion.redFlags.redFlagCriteria',
            'participants.user',
            'participants.evaluation.scores',
            'participants.evaluation.redFlags',
        ])->findOrFail($session->id);

        if (! in_array($session->status, [CalibrationSessionStatus::Reviewing, CalibrationSessionStatus::Completed], true)) {
            throw CalibrationComparisonNotAvailableException::forStatus($session->status->label());
        }

        $participants = $this->requiredParticipants($session);

        if ($participants->count() < 2) {
            throw CalibrationComparisonNotAvailableException::forReadiness();
        }

        foreach ($participants as $participant) {
            $this->assertValidEvaluation($session, $participant);
        }

        $scoresByEvaluation = $participants
            ->mapWithKeys(fn (CalibrationParticipant $participant) => [
                $participant->evaluation_id => $participant->evaluation->scores->keyBy('criteria_version_id'),
            ]);

        $evaluators = $participants->map(fn (CalibrationParticipant $participant) => $this->evaluatorRow($participant))->values()->all();
        $scoreMetrics = $this->scoreMetrics($evaluators, $session);

        $sections = [];
        $metrics = [
            'criteria_total' => 0,
            'comparable_criteria' => 0,
            'incomplete_criteria' => 0,
            'exact_agreement' => 0,
            'agreement_percentage' => null,
            'divergent_criteria' => 0,
            'response_divergent_criteria' => 0,
            'na_divergent_criteria' => 0,
            'score_divergent_criteria' => 0,
            'evidence_divergent_criteria' => 0,
        ];

        $sectionsRows = $session->formVersion?->sections ?? collect();

        if ($sectionsRows->isEmpty()) {
            throw CalibrationComparisonNotAvailableException::forInvalidData('el formulario no tiene secciones configuradas.');
        }

        foreach ($sectionsRows as $section) {
            $criteriaRows = [];

            foreach ($section->criteria as $criterion) {
                $criteriaVersion = $criterion->criteriaVersion;
                $responses = [];

                foreach ($participants as $participant) {
                    $score = $scoresByEvaluation->get($participant->evaluation_id)?->get($criterion->criteria_version_id);

                    $responses[] = $this->responseRow($participant, $score, $criterion);
                }

                $row = $this->criterionRow($criterion, $criteriaVersion, $responses);
                $criteriaRows[] = $row;

                $metrics['criteria_total']++;

                if ($row['comparable']) {
                    $metrics['comparable_criteria']++;
                } else {
                    $metrics['incomplete_criteria']++;
                }

                if ($row['exact_agreement']) {
                    $metrics['exact_agreement']++;
                }

                if ($row['has_divergence']) {
                    $metrics['divergent_criteria']++;
                }

                $metrics['response_divergent_criteria'] += $row['status'] === 'response_divergence' ? 1 : 0;
                $metrics['na_divergent_criteria'] += $row['status'] === 'na_divergence' ? 1 : 0;
                $metrics['score_divergent_criteria'] += $row['status'] === 'score_divergence' ? 1 : 0;
                $metrics['evidence_divergent_criteria'] += $row['evidence_divergence'] ? 1 : 0;
            }

            $sections[] = [
                'section_id' => $section->id,
                'name' => $section->name,
                'criteria' => $criteriaRows,
            ];
        }

        $redFlags = $this->redFlagRows($session, $participants);
        $metrics['red_flag_divergences'] = collect($redFlags)->where('divergent', true)->count();
        $metrics['agreement_percentage'] = $metrics['comparable_criteria'] > 0
            ? round(($metrics['exact_agreement'] / $metrics['comparable_criteria']) * 100, 1)
            : null;

        return [
            'session' => [
                'id' => $session->id,
                'code' => $session->code,
                'title' => $session->title,
                'status' => $session->status->value,
                'status_label' => $session->status->label(),
                'employee' => $session->employee?->full_name,
                'queue' => $session->queue?->name,
                'form' => $session->formVersion?->form?->name,
                'form_version' => $session->formVersion?->version,
            ],
            'evaluators' => $evaluators,
            'score_metrics' => $scoreMetrics,
            'sections' => $sections,
            'red_flags' => $redFlags,
            'metrics' => $metrics,
        ];
    }

    /**
     * @return Collection<int, CalibrationParticipant>
     */
    private function requiredParticipants(CalibrationSession $session): Collection
    {
        return $session->participants
            ->filter(fn (CalibrationParticipant $participant) => $participant->role->canEvaluate()
                && $participant->status !== CalibrationParticipantStatus::Withdrawn)
            ->values();
    }

    private function assertValidEvaluation(CalibrationSession $session, CalibrationParticipant $participant): void
    {
        $evaluation = $participant->evaluation;

        if ($evaluation === null || $participant->evaluation_id === null) {
            throw CalibrationComparisonNotAvailableException::forInvalidData('una participación no tiene evaluación asociada.');
        }

        if ($participant->status !== CalibrationParticipantStatus::Submitted) {
            throw CalibrationComparisonNotAvailableException::forReadiness();
        }

        if ($evaluation->evaluation_purpose !== EvaluationPurpose::Calibration
            || $evaluation->status !== EvaluationStatus::Completed) {
            throw CalibrationComparisonNotAvailableException::forInvalidData('una evaluación no está finalizada como calibración.');
        }

        if ($evaluation->evaluator_id !== $participant->user_id) {
            throw CalibrationComparisonNotAvailableException::forInvalidData('una evaluación no pertenece a su participante.');
        }

        if ($evaluation->form_version_id !== $session->form_version_id) {
            throw CalibrationComparisonNotAvailableException::forInvalidData('una evaluación usa otra versión del formulario.');
        }

        if ($evaluation->call_record_id !== $session->call_record_id
            || $evaluation->employee_id !== $session->employee_id) {
            throw CalibrationComparisonNotAvailableException::forInvalidData('una evaluación no corresponde a la interacción de la sesión.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function evaluatorRow(CalibrationParticipant $participant): array
    {
        $evaluation = $participant->evaluation;

        return [
            'participant_id' => $participant->id,
            'evaluation_id' => $evaluation->id,
            'user_id' => $participant->user_id,
            'user_name' => $participant->user?->name ?? 'Evaluador',
            'score_base' => $evaluation->score_base,
            'score_final' => $evaluation->score_final ?? $evaluation->score,
            'classification' => $evaluation->classification,
            'criteria_evaluated' => $evaluation->scores->count(),
            'na_count' => $evaluation->scores->filter(fn (EvaluationScore $score) => $score->respuesta === EvaluationAnswer::NoAplica)->count(),
            'red_flag_count' => $evaluation->redFlags->count(),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $evaluators
     * @return array<string, mixed>
     */
    private function scoreMetrics(array $evaluators, CalibrationSession $session): array
    {
        if (collect($evaluators)->contains(fn (array $evaluator) => $evaluator['score_final'] === null)) {
            throw CalibrationComparisonNotAvailableException::forInvalidData('falta la puntuación final de un evaluador.');
        }

        $scores = collect($evaluators)->pluck('score_final')->map(fn ($score) => (int) $score)->values();

        if ($scores->count() < 2) {
            throw CalibrationComparisonNotAvailableException::forInvalidData('no hay suficientes puntuaciones finales.');
        }

        $min = $scores->min();
        $max = $scores->max();
        $range = $max - $min;
        $mean = round($scores->avg(), 1);
        $median = $this->median($scores->all());

        $pairDifferences = [];
        $values = $scores->all();
        $count = count($values);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $pairDifferences[] = abs($values[$i] - $values[$j]);
            }
        }

        return [
            'min' => $min,
            'max' => $max,
            'range' => $range,
            'mean' => $mean,
            'median' => $median,
            'average_absolute_difference' => $pairDifferences !== []
                ? round(array_sum($pairDifferences) / count($pairDifferences), 1)
                : 0.0,
            'threshold' => $session->score_threshold,
            'threshold_exceeded' => $range > $session->score_threshold,
        ];
    }

    /**
     * @param  array<int, int>  $values
     */
    private function median(array $values): float
    {
        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        return $count % 2 === 0
            ? round(($values[$middle - 1] + $values[$middle]) / 2, 1)
            : (float) $values[$middle];
    }

    /**
     * @return array<string, mixed>
     */
    private function responseRow(
        CalibrationParticipant $participant,
        ?EvaluationScore $score,
        FormCriterion $criterion,
    ): array {
        return [
            'participant_id' => $participant->id,
            'user_id' => $participant->user_id,
            'user_name' => $participant->user?->name ?? 'Evaluador',
            'criterio_text' => $score?->criterio_text,
            'answer' => $score?->respuesta?->value,
            'answer_label' => $score?->respuesta?->label(),
            'points' => $score?->puntaje_obtenido,
            'comment' => $score?->comentario,
            'evidence' => $score?->evidencia,
            'has_evidence' => filled($score?->evidencia),
            'weight' => $score?->peso ?? $criterion->effectiveWeight(),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $responses
     * @return array<string, mixed>
     */
    private function criterionRow(
        FormCriterion $criterion,
        mixed $criteriaVersion,
        array $responses,
    ): array {
        $comparable = collect($responses)->every(fn (array $response) => $response['answer'] !== null && $response['points'] !== null);
        $answers = collect($responses)->pluck('answer')->filter(fn ($answer) => $answer !== null)->values();
        $points = collect($responses)->pluck('points')->filter(fn ($point) => $point !== null)->values();
        $allSameAnswer = $answers->isNotEmpty() && $answers->unique()->count() === 1;
        $hasNa = $answers->contains(EvaluationAnswer::NoAplica->value);
        $hasApplicable = $answers->contains(fn ($answer) => $answer !== EvaluationAnswer::NoAplica->value);
        $pointsRange = $points->isNotEmpty() ? $points->max() - $points->min() : null;
        $evidencePresence = collect($responses)->pluck('has_evidence')->unique()->count();
        $evidenceDivergence = (bool) $criterion->evidence_required && $evidencePresence > 1;

        $status = 'incomplete';

        if ($comparable) {
            if (! $allSameAnswer && $hasNa && $hasApplicable) {
                $status = 'na_divergence';
            } elseif (! $allSameAnswer) {
                $status = 'response_divergence';
            } elseif ($pointsRange !== null && $pointsRange > 0) {
                $status = 'score_divergence';
            } else {
                $status = 'consistent';
            }
        }

        return [
            'criteria_version_id' => $criteriaVersion?->id,
            'code' => $criteriaVersion?->criteria?->code,
            'text' => collect($responses)->pluck('criterio_text')->filter()->first()
                ?? $criteriaVersion?->criterio_text,
            'label' => $criteriaVersion?->criterio_text,
            'weight' => $responses[0]['weight'] ?? $criterion->effectiveWeight(),
            'responses' => $responses,
            'comparable' => $comparable,
            'exact_agreement' => $comparable && $allSameAnswer,
            'status' => $status,
            'status_label' => $this->statusLabel($status),
            'has_divergence' => $comparable && ($status !== 'consistent' || $evidenceDivergence),
            'evidence_divergence' => $evidenceDivergence,
            'points_min' => $points->isNotEmpty() ? $points->min() : null,
            'points_max' => $points->isNotEmpty() ? $points->max() : null,
            'points_range' => $pointsRange,
        ];
    }

    /**
     * @param  Collection<int, CalibrationParticipant>  $participants
     * @return array<int, array<string, mixed>>
     */
    private function redFlagRows(CalibrationSession $session, Collection $participants): array
    {
        $rows = [];

        foreach ($session->formVersion?->redFlags ?? collect() as $formRedFlag) {
            $redFlag = $formRedFlag->redFlagCriteria;

            if ($redFlag === null) {
                continue;
            }

            $responses = $participants->map(function (CalibrationParticipant $participant) use ($redFlag) {
                $selected = $participant->evaluation->redFlags
                    ->contains('red_flag_criteria_id', $redFlag->id);

                return [
                    'participant_id' => $participant->id,
                    'user_name' => $participant->user?->name ?? 'Evaluador',
                    'selected' => $selected,
                ];
            })->values()->all();

            $selectedValues = collect($responses)->pluck('selected')->unique();

            $rows[] = [
                'red_flag_criteria_id' => $redFlag->id,
                'text' => $redFlag->criterio_text,
                'responses' => $responses,
                'divergent' => $selectedValues->count() > 1,
            ];
        }

        return $rows;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'consistent' => 'Consistente',
            'response_divergence' => 'Diferencia de respuesta',
            'na_divergence' => 'Diferencia N/A',
            'score_divergence' => 'Diferencia de puntuación',
            default => 'Incompleto',
        };
    }
}
