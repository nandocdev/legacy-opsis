<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Intelligence;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\DTOs\Intelligence\ComparabilityAssessmentDTO;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Queries\HistoricalUnitAttributionQuery;
use Illuminate\Database\Eloquent\Builder;

final class BuildAnalyticalBaseQueryAction
{
    public function __construct(
        private readonly HistoricalUnitAttributionQuery $historicalUnits,
    ) {}

    /**
     * Construye la consulta analítica canónica de evaluaciones operativas completadas.
     *
     * Excluye evaluaciones anuladas, eliminadas, pendientes, en progreso y de calibración,
     * y aplica el scope organizacional del usuario consultante.
     *
     * @return Builder<Evaluation>
     */
    public function execute(
        AnalyticalContextDTO $context,
        string $startDate,
        string $endDate,
        ?User $viewer = null,
    ): Builder {
        $resolvedViewer = $viewer ?? ($context->viewerId !== null ? User::find($context->viewerId) : null);

        return Evaluation::query()
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->whereBetween('dteval', [$startDate, $endDate])
            ->when($resolvedViewer !== null, fn (Builder $query) => $query->visibleTo($resolvedViewer))
            ->when($context->queueId !== null, fn (Builder $query) => $query->where('queue_id', $context->queueId))
            ->when($context->employeeId !== null, fn (Builder $query) => $query->where('employee_id', $context->employeeId))
            ->when($context->teamId !== null, fn (Builder $query) => $query->whereHas('employee', fn (Builder $emp) => $emp->where('team_id', $context->teamId)))
            ->when($context->unitId !== null, fn (Builder $query) => $this->historicalUnits->applyEvaluationInUnit($query, $context->unitId))
            ->when($context->channelId !== null, fn (Builder $query) => $query->whereHas('queue', fn (Builder $q) => $q->where('channel_id', $context->channelId)))
            ->when($context->sourceType !== null, fn (Builder $query) => $query->whereHas('interaction', fn (Builder $i) => $i->where('source_type', $context->sourceType)));
    }

    public function assessComparability(AnalyticalContextDTO $context, ?User $viewer = null): ComparabilityAssessmentDTO
    {
        $currentQuery = $this->execute($context, $context->periodStart, $context->periodEnd, $viewer);
        $baselineQuery = $this->execute($context, $context->baselineStart, $context->baselineEnd, $viewer);

        $currentSampleSize = (clone $currentQuery)->count();
        $baselineSampleSize = (clone $baselineQuery)->count();

        $currentForms = (clone $currentQuery)
            ->whereNotNull('form_version_id')
            ->distinct()
            ->pluck('form_version_id')
            ->map(fn ($id): string => (string) $id)
            ->sort()
            ->values()
            ->all();

        $baselineForms = (clone $baselineQuery)
            ->whereNotNull('form_version_id')
            ->distinct()
            ->pluck('form_version_id')
            ->map(fn ($id): string => (string) $id)
            ->sort()
            ->values()
            ->all();

        $limitations = [];

        if ($currentSampleSize < $context->minSampleSize) {
            $limitations[] = 'insufficient_current_sample';
        }

        if ($baselineSampleSize < $context->minSampleSize) {
            $limitations[] = 'insufficient_baseline_sample';
        }

        $formsCompatible = $currentForms === [] || $baselineForms === [] || $currentForms === $baselineForms;

        if (! $formsCompatible) {
            $limitations[] = 'incompatible_form_versions';
        }

        if ($context->periodEnd > now()->toDateString()) {
            $limitations[] = 'incomplete_current_period';
        }

        $isComparable = $currentSampleSize >= $context->minSampleSize
            && $baselineSampleSize >= $context->minSampleSize
            && $formsCompatible;

        return new ComparabilityAssessmentDTO(
            isComparable: $isComparable,
            currentSampleSize: $currentSampleSize,
            baselineSampleSize: $baselineSampleSize,
            minSampleSize: $context->minSampleSize,
            currentFormVersionIds: $currentForms,
            baselineFormVersionIds: $baselineForms,
            formsCompatible: $formsCompatible,
            limitations: $limitations,
        );
    }

    public function canonicalScoreSql(): string
    {
        return 'coalesce(quality_evaluations.score_final, quality_evaluations.score)';
    }
}
