<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Intelligence;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\DTOs\Intelligence\ImprovementOpportunityDTO;
use App\Modules\QualityModule\DTOs\Intelligence\QualityRiskSignalDTO;
use App\Modules\QualityModule\DTOs\Intelligence\RecurringPatternDTO;
use Illuminate\Support\Collection;

final class IdentifyImprovementOpportunitiesAction
{
    public function __construct(
        private DetectQualityRiskSignalsAction $signalsAction,
        private DetectRecurringFindingsAction $recurringAction,
    ) {}

    /**
     * @return Collection<int, ImprovementOpportunityDTO>
     */
    public function execute(AnalyticalContextDTO $context, ?User $viewer = null): Collection
    {
        $resolvedViewer = $viewer ?? ($context->viewerId !== null ? User::find($context->viewerId) : null);
        $signals = $this->signalsAction->execute($context, $resolvedViewer);
        $recurring = $this->recurringAction->execute($context, $resolvedViewer);

        $opportunities = collect();

        foreach ($recurring['by_criterion'] as $criterion) {
            if (! $criterion instanceof RecurringPatternDTO || ! $criterion->meetsMinSample || $criterion->rate < 30.0) {
                continue;
            }

            $opportunities->push(new ImprovementOpportunityDTO(
                id: sha1("opp:criterion:{$criterion->entityId}:{$context->periodStart}"),
                area: 'Formación',
                priority: $criterion->rate >= 50.0 ? 'high' : 'medium',
                title: "Refuerzo en criterio: {$criterion->label}",
                observation: "Incumplimiento en {$criterion->occurrences} de {$criterion->denominator} evaluaciones aplicables ({$criterion->rate}%).",
                evidenceSummary: "{$criterion->affectedAgents} agentes distintos afectados en {$context->periodStart}..{$context->periodEnd}.",
                interpretation: 'La concentración de fallas en este criterio sugiere una posible brecha de conocimiento operativo o claridad del guion.',
                recommendation: 'Evaluar sesión de refuerzo grupal o revisión de guía operativa para este criterio antes de abrir planes individuales.',
                limitations: $criterion->limitations,
                evidenceEvaluationIds: $criterion->evidenceEvaluationIds,
            ));
        }

        foreach ($signals as $signal) {
            if (! $signal instanceof QualityRiskSignalDTO || $signal->signalType !== 'score_deterioration') {
                continue;
            }

            $opportunities->push(new ImprovementOpportunityDTO(
                id: sha1("opp:deterioration:{$signal->entityType}:{$signal->entityId}:{$context->periodStart}"),
                area: 'Procesos',
                priority: $signal->severity === 'high' ? 'high' : 'medium',
                title: "Revisión operacional en {$signal->entityLabel}",
                observation: $signal->explanation,
                evidenceSummary: "Observado {$signal->observedMetric} vs baseline {$signal->baseline}.",
                interpretation: 'El descenso sostenido sugiere cambios en carga, complejidad de casos o adherencia a procedimientos.',
                recommendation: 'Realizar sesión de calibración o revisión de procesos con supervisores del ámbito afectado.',
                limitations: [],
                evidenceEvaluationIds: $signal->evidenceEvaluationIds,
            ));
        }

        return $opportunities
            ->unique('id')
            ->sortByDesc(fn (ImprovementOpportunityDTO $o): int => $o->priority === 'high' ? 2 : 1)
            ->values();
    }
}
