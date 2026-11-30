<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Intelligence;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\DTOs\Intelligence\ComparabilityAssessmentDTO;
use App\Modules\QualityModule\DTOs\Intelligence\TrendComparisonDTO;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Queries\HistoricalUnitAttributionQuery;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use Illuminate\Support\Collection;

final class AnalyzeQualityTrendsAction
{
    private const SIGNIFICANCE_THRESHOLD = 2.0;

    public function __construct(
        private BuildAnalyticalBaseQueryAction $baseQuery,
        private HistoricalUnitAttributionQuery $historicalUnits,
        private OrganizationalUnitLookupInterface $unitLookup,
    ) {}

    /**
     * @return array{
     *     comparability: ComparabilityAssessmentDTO,
     *     overall: TrendComparisonDTO,
     *     by_queue: Collection<int, TrendComparisonDTO>,
     *     by_team: Collection<int, TrendComparisonDTO>,
     *     by_unit: Collection<int, TrendComparisonDTO>,
     *     by_criterion: Collection<int, TrendComparisonDTO>,
     *     daily_series: Collection<int, array{date: string, average: float, total: int}>
     * }
     */
    public function execute(AnalyticalContextDTO $context, ?User $viewer = null): array
    {
        $resolvedViewer = $viewer ?? ($context->viewerId !== null ? User::find($context->viewerId) : null);
        $comparability = $this->baseQuery->assessComparability($context, $resolvedViewer);

        $currentBase = $this->baseQuery->execute($context, $context->periodStart, $context->periodEnd, $resolvedViewer);
        $baselineBase = $this->baseQuery->execute($context, $context->baselineStart, $context->baselineEnd, $resolvedViewer);
        $scoreSql = $this->baseQuery->canonicalScoreSql();

        $currentAvg = $comparability->currentSampleSize > 0
            ? round((float) ((clone $currentBase)->selectRaw("avg({$scoreSql}) as avg_score")->value('avg_score') ?? 0), 1)
            : null;

        $baselineAvg = $comparability->baselineSampleSize > 0
            ? round((float) ((clone $baselineBase)->selectRaw("avg({$scoreSql}) as avg_score")->value('avg_score') ?? 0), 1)
            : null;

        $overall = $this->buildComparison(
            dimension: 'overall',
            entityId: null,
            label: 'Global',
            currentAvg: $currentAvg,
            baselineAvg: $baselineAvg,
            currentCount: $comparability->currentSampleSize,
            baselineCount: $comparability->baselineSampleSize,
            isComparable: $comparability->isComparable,
            limitations: $comparability->limitations,
        );

        $dailySeries = (clone $currentBase)
            ->selectRaw("dteval, avg({$scoreSql}) as avg_score, count(*) as total")
            ->groupBy('dteval')
            ->orderBy('dteval')
            ->get()
            ->map(fn ($row): array => [
                'date' => (string) $row->dteval?->format('Y-m-d'),
                'average' => round((float) $row->avg_score, 1),
                'total' => (int) $row->total,
            ])
            ->values();

        return [
            'comparability' => $comparability,
            'overall' => $overall,
            'by_queue' => $this->compareByQueue($context, $currentBase, $baselineBase, $scoreSql),
            'by_team' => $this->compareByTeam($context, $currentBase, $baselineBase, $scoreSql),
            'by_unit' => $this->compareByUnit($context, $currentBase, $baselineBase, $scoreSql),
            'by_criterion' => $this->compareByCriterion($context, $currentBase, $baselineBase),
            'daily_series' => $dailySeries,
        ];
    }

    /**
     * @return Collection<int, TrendComparisonDTO>
     */
    private function compareByQueue(
        AnalyticalContextDTO $context,
        mixed $currentBase,
        mixed $baselineBase,
        string $scoreSql,
    ): Collection {
        $currentRows = (clone $currentBase)
            ->selectRaw("queue_id, count(*) as total, avg({$scoreSql}) as avg_score")
            ->groupBy('queue_id')
            ->get()
            ->keyBy('queue_id');

        $baselineRows = (clone $baselineBase)
            ->selectRaw("queue_id, count(*) as total, avg({$scoreSql}) as avg_score")
            ->groupBy('queue_id')
            ->get()
            ->keyBy('queue_id');

        $queueIds = $currentRows->keys()->merge($baselineRows->keys())->unique()->values();
        $queueNames = CallQueue::whereIn('id', $queueIds)->pluck('name', 'id');

        return $queueIds->map(function ($queueId) use ($context, $currentBase, $baselineBase, $currentRows, $baselineRows, $queueNames): TrendComparisonDTO {
            $cur = $currentRows->get($queueId);
            $base = $baselineRows->get($queueId);

            $curCount = (int) ($cur->total ?? 0);
            $baseCount = (int) ($base->total ?? 0);

            $curForms = (clone $currentBase)->where('queue_id', $queueId)->whereNotNull('form_version_id')->distinct()->pluck('form_version_id')->sort()->values()->all();
            $baseForms = (clone $baselineBase)->where('queue_id', $queueId)->whereNotNull('form_version_id')->distinct()->pluck('form_version_id')->sort()->values()->all();
            $formsCompatible = $curForms === [] || $baseForms === [] || $curForms === $baseForms;

            $limitations = $this->entityLimitations($curCount, $baseCount, $context->minSampleSize, $formsCompatible);

            return $this->buildComparison(
                dimension: 'queue',
                entityId: (int) $queueId,
                label: (string) ($queueNames[$queueId] ?? '—'),
                currentAvg: $cur ? round((float) $cur->avg_score, 1) : null,
                baselineAvg: $base ? round((float) $base->avg_score, 1) : null,
                currentCount: $curCount,
                baselineCount: $baseCount,
                isComparable: $limitations === [],
                limitations: $limitations,
            );
        })->sortByDesc('currentSampleSize')->values();
    }

    /**
     * @return Collection<int, TrendComparisonDTO>
     */
    private function compareByTeam(
        AnalyticalContextDTO $context,
        mixed $currentBase,
        mixed $baselineBase,
        string $scoreSql,
    ): Collection {
        $currentRows = (clone $currentBase)
            ->join('employees', 'employees.id', '=', 'quality_evaluations.employee_id')
            ->selectRaw("employees.team_id, count(*) as total, avg({$scoreSql}) as avg_score")
            ->groupBy('employees.team_id')
            ->get()
            ->keyBy(fn ($row) => $row->team_id ?? 'none');

        $baselineRows = (clone $baselineBase)
            ->join('employees', 'employees.id', '=', 'quality_evaluations.employee_id')
            ->selectRaw("employees.team_id, count(*) as total, avg({$scoreSql}) as avg_score")
            ->groupBy('employees.team_id')
            ->get()
            ->keyBy(fn ($row) => $row->team_id ?? 'none');

        $teamKeys = $currentRows->keys()->merge($baselineRows->keys())->unique()->values();
        $teamIds = $teamKeys->filter(fn ($k) => $k !== 'none')->values();
        $teamNames = Team::whereIn('id', $teamIds)->pluck('name', 'id');

        return $teamKeys->map(function ($teamKey) use ($context, $currentRows, $baselineRows, $teamNames): TrendComparisonDTO {
            $cur = $currentRows->get($teamKey);
            $base = $baselineRows->get($teamKey);

            $curCount = (int) ($cur->total ?? 0);
            $baseCount = (int) ($base->total ?? 0);
            $limitations = $this->entityLimitations($curCount, $baseCount, $context->minSampleSize, true);

            return $this->buildComparison(
                dimension: 'team',
                entityId: $teamKey === 'none' ? null : (int) $teamKey,
                label: $teamKey === 'none' ? 'Sin equipo' : (string) ($teamNames[$teamKey] ?? '—'),
                currentAvg: $cur ? round((float) $cur->avg_score, 1) : null,
                baselineAvg: $base ? round((float) $base->avg_score, 1) : null,
                currentCount: $curCount,
                baselineCount: $baseCount,
                isComparable: $limitations === [],
                limitations: $limitations,
            );
        })->sortByDesc('currentSampleSize')->values();
    }

    /**
     * Comparativa por unidad organizacional histórica: cada evaluación se
     * atribuye a la unidad vigente en su `dteval`. Las evaluaciones sin
     * adscripción válida quedan bajo `null` (no resuelto), sin inferencias.
     *
     * @return Collection<int, TrendComparisonDTO>
     */
    private function compareByUnit(
        AnalyticalContextDTO $context,
        mixed $currentBase,
        mixed $baselineBase,
        string $scoreSql,
    ): Collection {
        $currentRows = (clone $currentBase)
            ->select('quality_evaluations.id', 'quality_evaluations.employee_id', 'quality_evaluations.dteval')
            ->selectRaw("{$scoreSql} as avg_score")
            ->get();
        $baselineRows = (clone $baselineBase)
            ->select('quality_evaluations.id', 'quality_evaluations.employee_id', 'quality_evaluations.dteval')
            ->selectRaw("{$scoreSql} as avg_score")
            ->get();

        $unitMap = $this->historicalUnits->unitMapForEvaluations(
            $currentRows->concat($baselineRows)
        );

        $group = function (Collection $rows) use ($unitMap): Collection {
            return $rows->groupBy(fn ($row) => $unitMap[(string) $row->id] ?? 'none');
        };

        $currentByUnit = $group($currentRows);
        $baselineByUnit = $group($baselineRows);

        $unitKeys = $currentByUnit->keys()
            ->merge($baselineByUnit->keys())
            ->unique()
            ->values();

        $unitNames = [];
        foreach ($unitKeys->filter(fn ($k) => $k !== 'none') as $unitKey) {
            $unitNames[$unitKey] = $this->unitLookup->findById((int) $unitKey)?->name ?? "Unidad #{$unitKey}";
        }

        return $unitKeys->map(function ($unitKey) use ($context, $currentByUnit, $baselineByUnit, $unitNames): TrendComparisonDTO {
            $cur = $currentByUnit->get($unitKey, collect());
            $base = $baselineByUnit->get($unitKey, collect());

            $curCount = $cur->count();
            $baseCount = $base->count();
            $limitations = $this->entityLimitations($curCount, $baseCount, $context->minSampleSize, true);

            return $this->buildComparison(
                dimension: 'unit',
                entityId: $unitKey === 'none' ? null : (int) $unitKey,
                label: $unitKey === 'none' ? 'Sin adscripción' : (string) ($unitNames[$unitKey] ?? '—'),
                currentAvg: $curCount > 0 ? round((float) $cur->avg('avg_score'), 1) : null,
                baselineAvg: $baseCount > 0 ? round((float) $base->avg('avg_score'), 1) : null,
                currentCount: $curCount,
                baselineCount: $baseCount,
                isComparable: $limitations === [],
                limitations: $limitations,
            );
        })->sortByDesc('currentSampleSize')->values();
    }

    /**
     * @return Collection<int, TrendComparisonDTO>
     */
    private function compareByCriterion(
        AnalyticalContextDTO $context,
        mixed $currentBase,
        mixed $baselineBase,
    ): Collection {
        $currentEvalIds = (clone $currentBase)->pluck('id');
        $baselineEvalIds = (clone $baselineBase)->pluck('id');

        $currentRows = $this->criterionStatsForEvaluations($currentEvalIds);
        $baselineRows = $this->criterionStatsForEvaluations($baselineEvalIds);

        $criteriaIds = $currentRows->keys()->merge($baselineRows->keys())->unique()->values();

        return $criteriaIds->map(function ($criteriaId) use ($context, $currentRows, $baselineRows): TrendComparisonDTO {
            $cur = $currentRows->get($criteriaId);
            $base = $baselineRows->get($criteriaId);

            $curCount = (int) ($cur->eval_count ?? 0);
            $baseCount = (int) ($base->eval_count ?? 0);
            $limitations = $this->entityLimitations($curCount, $baseCount, $context->minSampleSize, true);

            $curAvg = $cur && (int) $cur->total_weight > 0
                ? round(((float) $cur->total_earned / (float) $cur->total_weight) * 100, 1)
                : null;

            $baseAvg = $base && (int) $base->total_weight > 0
                ? round(((float) $base->total_earned / (float) $base->total_weight) * 100, 1)
                : null;

            return $this->buildComparison(
                dimension: 'criterion',
                entityId: (string) $criteriaId,
                label: (string) ($cur->label ?? $base->label ?? 'Criterio'),
                currentAvg: $curAvg,
                baselineAvg: $baseAvg,
                currentCount: $curCount,
                baselineCount: $baseCount,
                isComparable: $limitations === [],
                limitations: $limitations,
            );
        })->sortByDesc('currentSampleSize')->values();
    }

    private function criterionStatsForEvaluations(Collection $evaluationIds): Collection
    {
        if ($evaluationIds->isEmpty()) {
            return collect();
        }

        return EvaluationScore::query()
            ->join('quality_criteria_versions as cv', 'cv.id', '=', 'quality_evaluation_scores.criteria_version_id')
            ->whereIn('quality_evaluation_scores.evaluation_id', $evaluationIds)
            ->where('quality_evaluation_scores.es_aplicable', true)
            ->selectRaw('cv.criteria_id, max(quality_evaluation_scores.criterio_text) as label, count(distinct quality_evaluation_scores.evaluation_id) as eval_count, sum(quality_evaluation_scores.puntaje_obtenido) as total_earned, sum(quality_evaluation_scores.peso) as total_weight')
            ->groupBy('cv.criteria_id')
            ->get()
            ->keyBy('criteria_id');
    }

    /**
     * @return array<int, string>
     */
    private function entityLimitations(int $curCount, int $baseCount, int $minSample, bool $formsCompatible): array
    {
        $limitations = [];

        if ($curCount < $minSample) {
            $limitations[] = 'insufficient_current_sample';
        }

        if ($baseCount < $minSample) {
            $limitations[] = 'insufficient_baseline_sample';
        }

        if (! $formsCompatible) {
            $limitations[] = 'incompatible_form_versions';
        }

        return $limitations;
    }

    /**
     * @param  array<int, string>  $limitations
     */
    private function buildComparison(
        string $dimension,
        int|string|null $entityId,
        string $label,
        ?float $currentAvg,
        ?float $baselineAvg,
        int $currentCount,
        int $baselineCount,
        bool $isComparable,
        array $limitations,
    ): TrendComparisonDTO {
        $delta = ($isComparable && $currentAvg !== null && $baselineAvg !== null)
            ? round($currentAvg - $baselineAvg, 1)
            : null;

        $direction = match (true) {
            $delta === null => 'inconclusive',
            $delta >= self::SIGNIFICANCE_THRESHOLD => 'improving',
            $delta <= -self::SIGNIFICANCE_THRESHOLD => 'declining',
            default => 'stable',
        };

        return new TrendComparisonDTO(
            dimension: $dimension,
            entityId: $entityId,
            label: $label,
            currentAverage: $currentAvg,
            baselineAverage: $baselineAvg,
            delta: $delta,
            currentSampleSize: $currentCount,
            baselineSampleSize: $baselineCount,
            isComparable: $isComparable,
            direction: $direction,
            limitations: $limitations,
        );
    }
}
