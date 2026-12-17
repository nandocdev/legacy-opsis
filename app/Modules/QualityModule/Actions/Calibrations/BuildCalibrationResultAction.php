<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\QualityModule\DTOs\CloseCalibrationSessionDTO;
use App\Modules\QualityModule\Models\CalibrationAgreement;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationRecommendation;
use App\Modules\QualityModule\Models\CalibrationSession;

final class BuildCalibrationResultAction
{
    public function __construct(
        private readonly BuildCalibrationComparisonAction $comparison,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(CalibrationSession $session, ?CloseCalibrationSessionDTO $overrides = null): array
    {
        $session = CalibrationSession::with([
            'employee.team',
            'queue',
            'formVersion.form',
            'formVersion.sections.criteria',
            'facilitator',
            'participants.user',
            'discrepancies.criteriaVersion.criteria',
            'discrepancies.redFlagCriteria',
            'discrepancies.participants.user',
            'discrepancies.entries.author',
            'discrepancies.entries.participant.user',
            'discrepancies.agreements',
            'discrepancies.resolver',
            'agreements.criteriaVersion.criteria',
            'agreements.formSection',
            'agreements.recorder',
            'agreements.discrepancies',
            'agreements.stances.participant.user',
            'agreements.stances.recorder',
            'recommendations.criteriaVersion.criteria',
            'recommendations.followUpUser',
            'recommendations.recorder',
            'recommendations.discrepancies',
        ])->findOrFail($session->id);

        $comparison = $this->comparison->execute($session);
        $sectionByCriterion = $session->formVersion?->sections
            ?->flatMap(fn ($section) => $section->criteria->mapWithKeys(
                fn ($criterion) => [$criterion->criteria_version_id => $section->name],
            ))
            ->all() ?? [];

        $discrepancies = $session->discrepancies->map(fn (CalibrationDiscrepancy $discrepancy) => [
            'id' => $discrepancy->id,
            'type' => $discrepancy->type->value,
            'type_label' => $discrepancy->type->label(),
            'status' => $discrepancy->status->value,
            'status_label' => $discrepancy->status->label(),
            'title' => $discrepancy->title,
            'criteria_version_id' => $discrepancy->criteria_version_id,
            'criteria_code' => $discrepancy->criteriaVersion?->criteria?->code,
            'criteria_text' => $discrepancy->criteriaVersion?->criterio_text,
            'criteria_section' => $sectionByCriterion[$discrepancy->criteria_version_id] ?? null,
            'red_flag_criteria_id' => $discrepancy->red_flag_criteria_id,
            'red_flag_text' => $discrepancy->redFlagCriteria?->criterio_text,
            'resolution_type' => $discrepancy->resolution_type?->value,
            'resolution_type_label' => $discrepancy->resolution_type?->label(),
            'resolution' => $discrepancy->resolution,
            'resolution_justification' => $discrepancy->resolution_justification,
            'resolved_by' => $discrepancy->resolved_by,
            'resolved_by_name' => $discrepancy->resolver?->name,
            'resolved_at' => $discrepancy->resolved_at?->toIso8601String(),
            'discussion_started_at' => $discrepancy->discussion_started_at?->toIso8601String(),
            'participants' => $discrepancy->participants->map(fn ($participant) => [
                'participant_id' => $participant->id,
                'user_name' => $participant->user?->name,
            ])->values()->all(),
            'entries' => $discrepancy->entries->map(fn ($entry) => [
                'id' => $entry->id,
                'entry_type' => $entry->entry_type->value,
                'entry_type_label' => $entry->entry_type->label(),
                'author_name' => $entry->author?->name,
                'participant_name' => $entry->participant?->user?->name,
                'body' => $entry->body,
                'metadata' => $entry->metadata,
                'created_at' => $entry->created_at?->toIso8601String(),
            ])->values()->all(),
            'agreement_ids' => $discrepancy->agreements->pluck('id')->values()->all(),
        ])->values()->all();

        $agreements = $session->agreements->map(fn (CalibrationAgreement $agreement) => [
            'id' => $agreement->id,
            'criteria_version_id' => $agreement->criteria_version_id,
            'criteria_code' => $agreement->criteriaVersion?->criteria?->code,
            'criteria_text' => $agreement->criteriaVersion?->criterio_text,
            'form_section_id' => $agreement->form_section_id,
            'form_section_name' => $agreement->formSection?->name,
            'outcome' => $agreement->outcome->value,
            'outcome_label' => $agreement->outcome->label(),
            'status' => $agreement->status->value,
            'status_label' => $agreement->status->label(),
            'interpretation' => $agreement->interpretation,
            'agreed_answer' => $agreement->agreed_answer,
            'justification' => $agreement->justification,
            'evidence' => $agreement->evidence,
            'observations' => $agreement->observations,
            'recorded_by' => $agreement->recorded_by,
            'recorded_by_name' => $agreement->recorder?->name,
            'decided_at' => $agreement->decided_at?->toIso8601String(),
            'discrepancy_ids' => $agreement->discrepancies->pluck('id')->values()->all(),
            'stances' => $agreement->stances->map(fn ($stance) => [
                'participant_id' => $stance->calibration_participant_id,
                'user_name' => $stance->participant?->user?->name,
                'stance' => $stance->stance->value,
                'stance_label' => $stance->stance->label(),
                'justification' => $stance->justification,
                'recorded_by' => $stance->recorded_by,
                'recorded_by_name' => $stance->recorder?->name,
                'responded_at' => $stance->responded_at?->toIso8601String(),
            ])->values()->all(),
        ])->values()->all();

        $recommendations = $session->recommendations->map(fn (CalibrationRecommendation $recommendation) => [
            'id' => $recommendation->id,
            'type' => $recommendation->type->value,
            'type_label' => $recommendation->type->label(),
            'title' => $recommendation->title,
            'description' => $recommendation->description,
            'reason' => $recommendation->reason,
            'priority' => $recommendation->priority->value,
            'priority_label' => $recommendation->priority->label(),
            'status' => $recommendation->status->value,
            'status_label' => $recommendation->status->label(),
            'criteria_version_id' => $recommendation->criteria_version_id,
            'criteria_code' => $recommendation->criteriaVersion?->criteria?->code,
            'criteria_text' => $recommendation->criteriaVersion?->criterio_text,
            'follow_up_user_id' => $recommendation->follow_up_user_id,
            'follow_up_user_name' => $recommendation->followUpUser?->name,
            'follow_up_at' => $recommendation->follow_up_at?->toIso8601String(),
            'observations' => $recommendation->observations,
            'recorded_by' => $recommendation->recorded_by,
            'recorded_by_name' => $recommendation->recorder?->name,
            'discrepancy_ids' => $recommendation->discrepancies->pluck('id')->values()->all(),
            'created_at' => $recommendation->created_at?->toIso8601String(),
            'updated_at' => $recommendation->updated_at?->toIso8601String(),
        ])->values()->all();

        $evaluatorCount = count($comparison['evaluators'] ?? []);
        $comparisonMetrics = $comparison['metrics'] ?? [];

        $counts = [
            'evaluations_finalized' => $evaluatorCount,
            'evaluations_valid' => $evaluatorCount,
            'criteria_total' => $comparisonMetrics['criteria_total'] ?? null,
            'criteria_comparable' => $comparisonMetrics['comparable_criteria'] ?? null,
            'criteria_incomplete' => $comparisonMetrics['incomplete_criteria'] ?? null,
            'red_flag_divergences' => $comparisonMetrics['red_flag_divergences'] ?? null,
            'score_range' => $comparison['score_metrics']['range'] ?? null,
            'discrepancies_total' => count($discrepancies),
            'discrepancies_resolved' => collect($discrepancies)->where('status', 'resolved')->count(),
            'discrepancies_unresolved' => collect($discrepancies)->where('status', 'unresolved')->count(),
            'agreements_total' => count($agreements),
            'recommendations_total' => count($recommendations),
            'recommendations_open' => collect($recommendations)->where('status', 'open')->count(),
        ];

        $summary = $overrides?->summary ?: $this->defaultSummary($counts, $comparison);
        $consensusScore = $overrides?->consensusScore;

        return [
            'session' => [
                'id' => $session->id,
                'code' => $session->code,
                'title' => $session->title,
                'employee' => $session->employee?->full_name,
                'employee_team' => $session->employee?->team?->name,
                'queue' => $session->queue?->name,
                'call_record_id' => $session->call_record_id,
                'interaction_id' => $session->interaction_id,
                'source_type' => $session->interaction?->source_type?->value,
                'form' => $session->formVersion?->form?->name,
                'form_version' => $session->formVersion?->version,
                'facilitator' => $session->facilitator?->name,
                'participants' => $session->participants->map(fn ($participant) => [
                    'participant_id' => $participant->id,
                    'user_name' => $participant->user?->name,
                    'role' => $participant->role->value,
                    'role_label' => $participant->role->label(),
                ])->values()->all(),
            ],
            'comparison' => $comparison,
            'discrepancies' => $discrepancies,
            'agreements' => $agreements,
            'recommendations' => $recommendations,
            'counts' => $counts,
            'consensus' => [
                'score' => $consensusScore,
                'justification' => $overrides?->consensusJustification,
                'is_automatic_mean' => false,
            ],
            'summary' => $summary,
            'conclusions' => $overrides?->conclusions,
            'facilitator_observations' => $overrides?->facilitatorObservations,
            'generated_by' => auth()->id(),
            'generated_by_name' => auth()->user()?->name,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $comparison
     */
    private function defaultSummary(array $counts, array $comparison): string
    {
        $evaluators = count($comparison['evaluators'] ?? []);
        $range = $comparison['score_metrics']['range'] ?? '—';

        return "Calibración con {$evaluators} evaluadores y rango de {$range} pts. "
            ."Discrepancias: {$counts['discrepancies_total']} "
            ."({$counts['discrepancies_resolved']} resueltas, {$counts['discrepancies_unresolved']} no resueltas). "
            ."Acuerdos registrados: {$counts['agreements_total']}. "
            ."Recomendaciones: {$counts['recommendations_total']}.";
    }
}
