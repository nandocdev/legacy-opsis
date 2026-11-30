<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Dashboard;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\ConnectModule\Models\Channel;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleCallRecordsAction;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\SamplingTarget;
use App\Modules\QualityModule\Queries\HistoricalUnitAttributionQuery;
use App\Modules\QualityModule\Services\QualityAccessService;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class BuildQualityDashboardAction
{
    public function __construct(
        private readonly CalculateSamplingComplianceAction $sampling,
        private readonly FindEligibleCallRecordsAction $findEligible,
        private readonly QualityAccessService $access,
        private readonly HistoricalUnitAttributionQuery $historicalUnits,
        private readonly OrganizationalUnitLookupInterface $unitLookup,
    ) {}

    /**
     * @param  array{date_from?: string|null, date_to?: string|null, queue_id?: int|null, team_id?: int|null, employee_id?: int|null, evaluator_id?: int|null, channel_id?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function execute(array $filters, ?User $viewer = null): array
    {
        $from = $filters['date_from'] ?? CarbonImmutable::now()->startOfMonth()->toDateString();
        $to = $filters['date_to'] ?? CarbonImmutable::now()->toDateString();

        // Filtro histórico: la unidad se resuelve por adscripción vigente en
        // la fecha de cada evento, no por la adscripción actual del empleado.
        $unitId = isset($filters['organizational_unit_id']) && $filters['organizational_unit_id'] !== ''
            ? (int) $filters['organizational_unit_id']
            : null;

        // Solo para consultas sin fecha de evento (pendientes, vencidas,
        // elegibilidad): miembros de la unidad en algún momento del período.
        $unitEmployeeIds = $unitId !== null
            ? $this->historicalUnits->employeeIdsInUnitRange($unitId, $from, $to)
            : null;

        $base = Evaluation::query()
            ->operational()
            ->when($viewer !== null, fn ($query) => $query->visibleTo($viewer))
            ->where('status', EvaluationStatus::Completed->value)
            ->whereBetween('dteval', [$from, $to])
            ->when($filters['queue_id'] ?? null, fn ($query, $value) => $query->where('queue_id', $value))
            ->when($filters['employee_id'] ?? null, fn ($query, $value) => $query->where('employee_id', $value))
            ->when($filters['evaluator_id'] ?? null, fn ($query, $value) => $query->where('evaluator_id', $value))
            ->when($unitId !== null, fn ($query) => $this->historicalUnits->applyEvaluationInUnit($query, $unitId))
            ->when($filters['team_id'] ?? null, fn ($query, $value) => $query->whereHas('employee', fn ($employee) => $employee->where('team_id', $value)))
            ->when($filters['channel_id'] ?? null, fn ($query, $value) => $query->whereHas('queue', fn ($queue) => $queue->where('channel_id', $value)));

        $completed = (clone $base)->count();
        $average = round((float) ((clone $base)->selectRaw('avg(coalesce(score_final, score)) as avg_score')->value('avg_score') ?? 0), 1);
        $withRedFlags = (clone $base)->where('has_redflag', true)->count();
        $feedbackPending = (clone $base)
            ->whereIn('feedback_status', [
                FeedbackStatus::None->value,
                FeedbackStatus::Pending->value,
                FeedbackStatus::Scheduled->value,
            ])
            ->count();

        $queueRows = (clone $base)
            ->selectRaw('queue_id, count(*) as total, avg(coalesce(score_final, score)) as average')
            ->groupBy('queue_id')
            ->get();

        $queueNames = CallQueue::whereIn('id', $queueRows->pluck('queue_id'))->pluck('name', 'id');

        $queueDistribution = $queueRows
            ->map(fn ($row) => [
                'label' => $queueNames[$row->queue_id] ?? '—',
                'total' => (int) $row->total,
                'average' => round((float) $row->average, 1),
            ])
            ->sortByDesc('total')
            ->values();

        $teamRows = (clone $base)
            ->join('employees', 'employees.id', '=', 'quality_evaluations.employee_id')
            ->selectRaw('employees.team_id, count(*) as total, avg(quality_evaluations.score_final) as average')
            ->groupBy('employees.team_id')
            ->get();

        $teamNames = Team::whereIn('id', $teamRows->pluck('team_id')->filter())->pluck('name', 'id');

        $teamDistribution = $teamRows
            ->map(fn ($row) => [
                'label' => $row->team_id ? ($teamNames[$row->team_id] ?? '—') : 'Sin equipo',
                'total' => (int) $row->total,
                'average' => round((float) $row->average, 1),
            ])
            ->sortByDesc('total')
            ->values();

        // Distribución por unidad organizacional histórica (aditiva): cada
        // evaluación se atribuye a la unidad vigente en su `dteval`. Sin
        // adscripción válida queda como «Sin adscripción», sin inferencias.
        // `team_distribution` se conserva como dimensión operativa actual.
        $unitDistribution = $this->unitDistribution(clone $base);

        $evaluationIds = (clone $base)->pluck('id');

        $topFailedCriteria = EvaluationScore::query()
            ->whereIn('evaluation_id', $evaluationIds)
            ->whereIn('respuesta', ['no_cumple', 'parcial'])
            ->selectRaw('criterio_text, count(*) as total')
            ->groupBy('criterio_text')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $trendRows = (clone $base)->get(['dteval', 'score_final']);
        $trend = $trendRows
            ->groupBy(fn (Evaluation $evaluation) => $evaluation->dteval?->format('Y-m-d'))
            ->map(fn ($items, $date) => [
                'date' => $date,
                'average' => round((float) $items->avg('score_final'), 1),
                'total' => $items->count(),
            ])
            ->sortKeys()
            ->values();

        $planned = $this->plannedEvaluations($filters, $from, $to);

        $inProgress = Evaluation::query()
            ->operational()
            ->when($viewer !== null, fn ($query) => $query->visibleTo($viewer))
            ->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value])
            ->whereBetween('dteval', [$from, $to])
            ->when($filters['queue_id'] ?? null, fn ($query, $value) => $query->where('queue_id', $value))
            ->when($filters['employee_id'] ?? null, fn ($query, $value) => $query->where('employee_id', $value))
            ->when($filters['evaluator_id'] ?? null, fn ($query, $value) => $query->where('evaluator_id', $value))
            ->when($unitId !== null, fn ($query) => $this->historicalUnits->applyEvaluationInUnit($query, $unitId))
            ->when($filters['team_id'] ?? null, fn ($query, $value) => $query->whereHas('employee', fn ($employee) => $employee->where('team_id', $value)))
            ->when($filters['channel_id'] ?? null, fn ($query, $value) => $query->whereHas('queue', fn ($queue) => $queue->where('channel_id', $value)))
            ->count();

        $availableQuery = $this->findEligible->buildQuery(array_filter([
            'queue_id' => $filters['queue_id'] ?? null,
            'employee_id' => $filters['employee_id'] ?? null,
            'date_from' => $from,
            'date_to' => $to,
        ], fn ($value) => $value !== null && $value !== ''), $viewer?->id);

        if ($unitEmployeeIds !== null) {
            $availableQuery->whereIn('employee_id', $unitEmployeeIds === [] ? [0] : $unitEmployeeIds);
        }

        $available = $availableQuery->count();

        $pendingToComplete = max(0, $planned - $completed);
        $pendingToStart = max(0, $planned - $completed - $inProgress);
        $overcompliance = max(0, $completed - $planned);

        $pendingStartCount = Evaluation::query()
            ->operational()
            ->when($viewer !== null, fn ($query) => $query->visibleTo($viewer))
            ->where('status', EvaluationStatus::Pending->value)
            ->when($filters['queue_id'] ?? null, fn ($query, $value) => $query->where('queue_id', $value))
            ->when($unitEmployeeIds !== null, fn ($query) => $query->whereIn('employee_id', $unitEmployeeIds === [] ? [0] : $unitEmployeeIds))
            ->when($filters['team_id'] ?? null, fn ($query, $value) => $query->whereHas('employee', fn ($employee) => $employee->where('team_id', $value)))
            ->count();

        $overdueCount = Evaluation::query()
            ->operational()
            ->when($viewer !== null, fn ($query) => $query->visibleTo($viewer))
            ->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->when($filters['queue_id'] ?? null, fn ($query, $value) => $query->where('queue_id', $value))
            ->when($unitEmployeeIds !== null, fn ($query) => $query->whereIn('employee_id', $unitEmployeeIds === [] ? [0] : $unitEmployeeIds))
            ->when($filters['team_id'] ?? null, fn ($query, $value) => $query->whereHas('employee', fn ($employee) => $employee->where('team_id', $value)))
            ->count();

        return [
            'from' => $from,
            'to' => $to,
            'average' => $average,
            'completed' => $completed,
            'in_progress' => $inProgress,
            'planned' => $planned,
            'pending' => $pendingToComplete,
            'pending_to_complete' => $pendingToComplete,
            'pending_to_start' => $pendingToStart,
            'overcompliance' => $overcompliance,
            'available' => $available,
            'pending_start_count' => $pendingStartCount,
            'overdue_count' => $overdueCount,
            'compliance' => $planned > 0 ? (int) round(($completed / $planned) * 100) : null,
            'with_red_flags' => $withRedFlags,
            'feedback_pending' => $feedbackPending,
            'queue_distribution' => $queueDistribution,
            'team_distribution' => $teamDistribution,
            'unit_distribution' => $unitDistribution,
            'top_failed_criteria' => $topFailedCriteria,
            'trend' => $trend,
            'alerts' => $this->alerts($filters, $viewer, $unitId, $unitEmployeeIds, $from, $to),
        ];
    }

    /**
     * Distribución de evaluaciones por unidad organizacional histórica.
     *
     * @return Collection<int, array{label: string, unit_id: int|null, total: int, average: float}>
     */
    private function unitDistribution(mixed $base): Collection
    {
        $rows = (clone $base)
            ->select('quality_evaluations.id', 'quality_evaluations.employee_id', 'quality_evaluations.dteval')
            ->selectRaw('coalesce(quality_evaluations.score_final, quality_evaluations.score) as avg_score')
            ->get();

        $unitMap = $this->historicalUnits->unitMapForEvaluations($rows);

        $unitIds = collect($unitMap)->filter(fn ($unit) => $unit !== null)->unique()->values();
        $unitNames = [];
        foreach ($unitIds as $id) {
            $unitNames[$id] = $this->unitLookup->findById((int) $id)?->name ?? "Unidad #{$id}";
        }

        return $rows
            ->groupBy(fn ($row) => $unitMap[(string) $row->id] ?? 'none')
            ->map(fn ($items, $key) => [
                'label' => $key === 'none' ? 'Sin adscripción' : (string) ($unitNames[$key] ?? '—'),
                'unit_id' => $key === 'none' ? null : (int) $key,
                'total' => $items->count(),
                'average' => round((float) $items->avg('avg_score'), 1),
            ])
            ->sortByDesc('total')
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function filterOptions(?User $viewer = null): array
    {
        $hasGlobal = $viewer === null || $this->access->hasGlobalScope($viewer);
        $teamIds = $hasGlobal ? null : $this->access->teamIdsFor($viewer);

        return [
            'queues' => CallQueue::qualityEvaluable()->orderBy('name')->get(),
            'teams' => Team::query()
                ->when($teamIds !== null, fn ($query) => $query->whereIn('id', $teamIds))
                ->orderBy('name')
                ->get(),
            'evaluators' => User::whereIn(
                'id',
                Evaluation::query()
                    ->operational()
                    ->when($viewer !== null, fn ($query) => $query->visibleTo($viewer))
                    ->select('evaluator_id')
                    ->distinct()
            )->orderBy('name')->get(),
            'channels' => Channel::orderBy('name')->get(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function plannedEvaluations(array $filters, string $from, string $to): int
    {
        $queueIds = isset($filters['queue_id'])
            ? [$filters['queue_id']]
            : CallQueue::qualityEvaluable()->pluck('id')->all();

        $total = 0;

        foreach ($queueIds as $queueId) {
            $target = SamplingTarget::query()
                ->where('queue_id', $queueId)
                ->where('is_active', true)
                ->where('period_start', '<=', $to)
                ->where('period_end', '>=', $from)
                ->latest('period_start')
                ->first();

            if ($target === null) {
                continue;
            }

            if ($target->target_total !== null) {
                $total += $target->target_total;

                continue;
            }

            if ($target->target_per_agent !== null) {
                $agents = CallRecord::query()
                    ->where('queue_id', $queueId)
                    ->whereBetween('ivr_started_at', [$from.' 00:00:00', $to.' 23:59:59'])
                    ->distinct()
                    ->count('employee_id');

                $total += $target->target_per_agent * $agents;
            }
        }

        return $total;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array{label: string, value: string, level: string}>
     */
    private function alerts(array $filters, ?User $viewer = null, ?int $unitId = null, ?array $unitEmployeeIds = null, ?string $from = null, ?string $to = null): array
    {
        $alerts = [];

        $rangeIds = $unitEmployeeIds === null ? null : ($unitEmployeeIds === [] ? [0] : $unitEmployeeIds);

        $scopedBase = fn () => Evaluation::query()
            ->operational()
            ->when($viewer !== null, fn ($query) => $query->visibleTo($viewer))
            ->when($filters['queue_id'] ?? null, fn ($query, $value) => $query->where('queue_id', $value))
            ->when($filters['employee_id'] ?? null, fn ($query, $value) => $query->where('employee_id', $value))
            ->when($filters['evaluator_id'] ?? null, fn ($query, $value) => $query->where('evaluator_id', $value))
            ->when($filters['team_id'] ?? null, fn ($query, $value) => $query->whereHas('employee', fn ($employee) => $employee->where('team_id', $value)))
            ->when($filters['channel_id'] ?? null, fn ($query, $value) => $query->whereHas('queue', fn ($queue) => $queue->where('channel_id', $value)));

        $overdue = $scopedBase()
            ->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->when($rangeIds !== null, fn ($query) => $query->whereIn('employee_id', $rangeIds))
            ->count();

        if ($overdue > 0) {
            $alerts[] = ['label' => 'Evaluaciones vencidas', 'value' => (string) $overdue, 'level' => 'red'];
        }

        $critical = $scopedBase()
            ->where('status', EvaluationStatus::Completed->value)
            ->where('has_redflag', true)
            ->whereBetween('dteval', [now()->subDays(7)->toDateString(), now()->toDateString()])
            ->when($unitId !== null, fn ($query) => $this->historicalUnits->applyEvaluationInUnit($query, $unitId))
            ->count();

        if ($critical > 0) {
            $alerts[] = ['label' => 'Hallazgos críticos (7 días)', 'value' => (string) $critical, 'level' => 'amber'];
        }

        $pendingFeedback = $scopedBase()
            ->where('status', EvaluationStatus::Completed->value)
            ->where('feedback_status', FeedbackStatus::None->value)
            ->when($rangeIds !== null, fn ($query) => $query->whereIn('employee_id', $rangeIds))
            ->count();

        if ($pendingFeedback > 0) {
            $alerts[] = ['label' => 'Feedback pendiente', 'value' => (string) $pendingFeedback, 'level' => 'amber'];
        }

        return $alerts;
    }
}
