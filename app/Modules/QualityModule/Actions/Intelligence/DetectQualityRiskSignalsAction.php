<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Intelligence;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\DTOs\Intelligence\QualityRiskSignalDTO;
use App\Modules\QualityModule\DTOs\Intelligence\RecurringPatternDTO;
use App\Modules\QualityModule\DTOs\Intelligence\TrendComparisonDTO;
use Illuminate\Support\Collection;

final class DetectQualityRiskSignalsAction
{
    public function __construct(
        private AnalyzeQualityTrendsAction $trends,
        private DetectRecurringFindingsAction $recurring,
    ) {}

    /**
     * @return Collection<int, QualityRiskSignalDTO>
     */
    public function execute(AnalyticalContextDTO $context, ?User $viewer = null): Collection
    {
        $resolvedViewer = $viewer ?? ($context->viewerId !== null ? User::find($context->viewerId) : null);
        $scopeLabel = $resolvedViewer !== null ? "user:{$resolvedViewer->id}" : 'global';
        $periodLabel = "{$context->periodStart}..{$context->periodEnd}";
        $detectedAt = now()->toIso8601String();

        $trendData = $this->trends->execute($context, $resolvedViewer);
        $recurringData = $this->recurring->execute($context, $resolvedViewer);

        $signals = collect();

        $trendCandidates = collect([$trendData['overall']])
            ->merge($trendData['by_queue'])
            ->merge($trendData['by_team']);

        foreach ($trendCandidates as $trend) {
            if (! $trend instanceof TrendComparisonDTO || ! $trend->isComparable || $trend->direction !== 'declining') {
                continue;
            }

            $severity = $trend->delta <= -5.0 ? 'high' : 'medium';
            $signals->push(new QualityRiskSignalDTO(
                id: sha1("score_deterioration:{$trend->dimension}:{$trend->entityId}:{$periodLabel}"),
                signalType: 'score_deterioration',
                severity: $severity,
                entityType: $trend->dimension,
                entityId: $trend->entityId,
                entityLabel: $trend->label,
                period: $periodLabel,
                observedMetric: "{$trend->currentAverage}% (n={$trend->currentSampleSize})",
                baseline: "{$trend->baselineAverage}% (n={$trend->baselineSampleSize})",
                rule: 'comparable_delta <= -2.0 pts (high <= -5.0)',
                explanation: "Deterioro de {$trend->delta} pts en {$trend->label} respecto al período base.",
                evidenceEvaluationIds: [],
                detectedAt: $detectedAt,
                scopeApplied: $scopeLabel,
            ));
        }

        foreach ($recurringData['by_criterion'] as $pattern) {
            if (! $pattern instanceof RecurringPatternDTO || ! $pattern->meetsMinSample || $pattern->rate < 40.0) {
                continue;
            }

            $signals->push(new QualityRiskSignalDTO(
                id: sha1("criterion_spike:{$pattern->entityId}:{$periodLabel}"),
                signalType: 'criterion_non_compliance_spike',
                severity: $pattern->rate >= 60.0 ? 'high' : 'medium',
                entityType: 'criterion',
                entityId: $pattern->entityId,
                entityLabel: $pattern->label,
                period: $periodLabel,
                observedMetric: "{$pattern->rate}% ({$pattern->occurrences}/{$pattern->denominator})",
                baseline: 'Umbral < 40.0%',
                rule: 'criterion_failure_rate >= 40.0% with meetsMinSample',
                explanation: "El criterio '{$pattern->label}' presenta {$pattern->rate}% de incumplimiento en {$pattern->denominator} evaluaciones aplicables.",
                evidenceEvaluationIds: $pattern->evidenceEvaluationIds,
                detectedAt: $detectedAt,
                scopeApplied: $scopeLabel,
            ));
        }

        foreach ($recurringData['by_red_flag'] as $pattern) {
            if (! $pattern instanceof RecurringPatternDTO || ! $pattern->meetsMinSample || $pattern->occurrences < 2 || $pattern->rate < 15.0) {
                continue;
            }

            $signals->push(new QualityRiskSignalDTO(
                id: sha1("red_flag:{$pattern->entityId}:{$periodLabel}"),
                signalType: 'recurrent_red_flag',
                severity: $pattern->rate >= 30.0 ? 'high' : 'medium',
                entityType: 'red_flag',
                entityId: $pattern->entityId,
                entityLabel: $pattern->label,
                period: $periodLabel,
                observedMetric: "{$pattern->rate}% ({$pattern->occurrences}/{$pattern->denominator})",
                baseline: 'Umbral < 15.0% o < 2 ocurrencias',
                rule: 'red_flag_occurrences >= 2 and rate >= 15.0% with meetsMinSample',
                explanation: "El hallazgo crítico '{$pattern->label}' se repitió {$pattern->occurrences} veces ({$pattern->affectedAgents} agentes).",
                evidenceEvaluationIds: $pattern->evidenceEvaluationIds,
                detectedAt: $detectedAt,
                scopeApplied: $scopeLabel,
            ));
        }

        foreach ($recurringData['by_agent'] as $pattern) {
            if (! $pattern instanceof RecurringPatternDTO || ! $pattern->meetsMinSample || $pattern->occurrences < 3 || $pattern->rate < 50.0) {
                continue;
            }

            $signals->push(new QualityRiskSignalDTO(
                id: sha1("agent_recurrence:{$pattern->entityId}:{$periodLabel}"),
                signalType: 'agent_finding_recurrence',
                severity: $pattern->occurrences >= 5 ? 'high' : 'medium',
                entityType: 'agent',
                entityId: $pattern->entityId,
                entityLabel: $pattern->label,
                period: $periodLabel,
                observedMetric: "{$pattern->rate}% ({$pattern->occurrences}/{$pattern->denominator})",
                baseline: 'Umbral < 50.0% o < 3 ocurrencias',
                rule: 'agent_recurrence >= 3 and rate >= 50.0% with meetsMinSample',
                explanation: "{$pattern->label} registra hallazgos en {$pattern->occurrences} de {$pattern->denominator} evaluaciones del período.",
                evidenceEvaluationIds: $pattern->evidenceEvaluationIds,
                detectedAt: $detectedAt,
                scopeApplied: $scopeLabel,
            ));
        }

        return $signals
            ->unique('id')
            ->sortByDesc(fn (QualityRiskSignalDTO $s): int => $s->severity === 'high' ? 2 : 1)
            ->values();
    }
}
