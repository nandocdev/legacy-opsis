<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CalibrationDiscrepancyStatus;
use App\Modules\QualityModule\Enums\CalibrationDiscrepancyType;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DetectCalibrationDiscrepanciesAction
{
    public function __construct(
        private readonly BuildCalibrationComparisonAction $comparison,
    ) {}

    /**
     * @return Collection<int, CalibrationDiscrepancy>
     */
    public function execute(CalibrationSession $session): Collection
    {
        return DB::transaction(function () use ($session) {
            $comparison = $this->comparison->execute($session);
            $persisted = collect();

            foreach ($comparison['sections'] as $section) {
                foreach ($section['criteria'] as $criterion) {
                    if ($criterion['status'] === 'incomplete') {
                        continue;
                    }

                    $responses = $criterion['responses'];
                    $participantIds = collect($responses)->pluck('participant_id')->all();
                    $observed = $this->criterionObservedValues($criterion);

                    if ($criterion['status'] === 'response_divergence') {
                        $persisted->push($this->persist(
                            $session,
                            CalibrationDiscrepancyType::ResponseDivergence,
                            $criterion['criteria_version_id'],
                            null,
                            $participantIds,
                            $observed,
                            ['points_range' => $criterion['points_range']],
                            "Diferencia de respuesta: {$criterion['label']}",
                        ));
                    }

                    if ($criterion['status'] === 'na_divergence') {
                        $persisted->push($this->persist(
                            $session,
                            CalibrationDiscrepancyType::NaDivergence,
                            $criterion['criteria_version_id'],
                            null,
                            $participantIds,
                            $observed,
                            ['points_range' => $criterion['points_range']],
                            "Diferencia de No aplica: {$criterion['label']}",
                        ));
                    }

                    if ($criterion['status'] === 'score_divergence') {
                        $persisted->push($this->persist(
                            $session,
                            CalibrationDiscrepancyType::ScoreDivergence,
                            $criterion['criteria_version_id'],
                            null,
                            $participantIds,
                            $observed,
                            ['points_range' => $criterion['points_range']],
                            "Diferencia de puntuación: {$criterion['label']}",
                        ));
                    }

                    if ($criterion['evidence_divergence']) {
                        $persisted->push($this->persist(
                            $session,
                            CalibrationDiscrepancyType::EvidenceDivergence,
                            $criterion['criteria_version_id'],
                            null,
                            $participantIds,
                            $observed,
                            [],
                            "Diferencia de evidencia: {$criterion['label']}",
                        ));
                    }
                }
            }

            foreach ($comparison['red_flags'] as $redFlag) {
                if (! $redFlag['divergent']) {
                    continue;
                }

                $participantIds = collect($redFlag['responses'])->pluck('participant_id')->all();

                $persisted->push($this->persist(
                    $session,
                    CalibrationDiscrepancyType::RedFlagDivergence,
                    null,
                    $redFlag['red_flag_criteria_id'],
                    $participantIds,
                    [
                        'responses' => $redFlag['responses'],
                    ],
                    [],
                    "Diferencia en hallazgo crítico: {$redFlag['text']}",
                ));
            }

            $persisted = $persisted->filter()->unique('id')->values();

            if ($persisted->isNotEmpty()) {
                AuditLog::log($session->withoutRelations(), 'discrepancies_detected');
            }

            return $persisted;
        });
    }

    /**
     * @param  array<int, string>  $participantIds
     * @param  array<string, mixed>  $observedValues
     * @param  array<string, mixed>  $difference
     */
    private function persist(
        CalibrationSession $session,
        CalibrationDiscrepancyType $type,
        ?string $criteriaVersionId,
        ?string $redFlagCriteriaId,
        array $participantIds,
        array $observedValues,
        array $difference,
        string $title,
    ): CalibrationDiscrepancy {
        $fingerprint = $this->fingerprint($session, $type, $criteriaVersionId, $redFlagCriteriaId);

        $discrepancy = CalibrationDiscrepancy::where('fingerprint', $fingerprint)->first();

        $payload = [
            'calibration_session_id' => $session->id,
            'criteria_version_id' => $criteriaVersionId,
            'red_flag_criteria_id' => $redFlagCriteriaId,
            'type' => $type,
            'title' => $title,
            'observed_values' => $observedValues,
            'difference' => $difference,
        ];

        if ($discrepancy === null) {
            $discrepancy = CalibrationDiscrepancy::create([
                ...$payload,
                'status' => CalibrationDiscrepancyStatus::Open,
                'fingerprint' => $fingerprint,
                'detected_at' => now(),
                'detected_by' => auth()->id(),
            ]);
        } else {
            $discrepancy->update($payload);
        }

        $discrepancy->participants()->sync($participantIds);

        return $discrepancy->load(['criteriaVersion.criteria', 'redFlagCriteria', 'participants.user']);
    }

    /**
     * @param  array<string, mixed>  $criterion
     * @return array<string, mixed>
     */
    private function criterionObservedValues(array $criterion): array
    {
        return [
            'criterio' => $criterion['label'],
            'responses' => collect($criterion['responses'])->map(fn (array $response) => [
                'participant_id' => $response['participant_id'],
                'user_name' => $response['user_name'],
                'answer' => $response['answer'],
                'answer_label' => $response['answer_label'],
                'points' => $response['points'],
            ])->all(),
        ];
    }

    private function fingerprint(
        CalibrationSession $session,
        CalibrationDiscrepancyType $type,
        ?string $criteriaVersionId,
        ?string $redFlagCriteriaId,
    ): string {
        return hash('sha256', implode('|', [
            $session->id,
            $type->value,
            $criteriaVersionId ?? '-',
            $redFlagCriteriaId ?? '-',
        ]));
    }
}
