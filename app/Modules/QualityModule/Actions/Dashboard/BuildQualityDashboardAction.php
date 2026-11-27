<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Dashboard;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleCallRecordsAction;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\SamplingTarget;
use Carbon\CarbonImmutable;

final class BuildQualityDashboardAction
{
    public function __construct(
        private readonly CalculateSamplingComplianceAction $sampling,
        private readonly FindEligibleCallRecordsAction $findEligible,
    ) {}

    /**
     * @param  array{date_from?: string|null, date_to?: string|null, queue_id?: int|null, team_id?: int|null, employee_id?: int|null, evaluator_id?: int|null, channel_id?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function execute(array $filters): array
    {
        $from = $filters['date_from'] ?? CarbonImmutable::now()->startOfMonth()->toDateString();
        $to = $filters['date_to'] ?? CarbonImmutable::now()->toDateString();

        $base = Evaluation::query()
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->whereBetween('dteval', [$from, $to])
            ->when($filters['queue_id'] ?? null, fn ($query, $value) => $query->where('queue_id', $value))
            ->when($filters['employee_id'] ?? null, fn ($query, $value) => $query->where('employee_id', $value))
            ->when($filters['evaluator_id'] ?? null, fn ($query, $value) => $query->where('evaluator_id', $value))
            ->when($filters['team_id'] ?? null, fn ($query, $value) => $query->whereHas('employee', fn ($employee) => $employee->where('team_id', $value)))
            ->when($filters['channel_id'] ?? null, fn ($query, $value) => $query->whereHas('queue', fn ($queue) => $queue->where('channel_id', $value)));

        $completed = (clone $base)->count();
        $average = round((float) (clone $base)->avg('score_final'), 1);
        $withRedFlags = (clone $base)->where('has_redflag', true)->count();
        $feedbackPending = (clone $base)
            ->whereIn('feedback_status', [
                FeedbackStatus::None->value,
                FeedbackStatus::Pending->value,
                FeedbackStatus::Scheduled->value,
            ])
            ->count();

        $queueRows = (clone $base)
            ->selectRaw('queue_id, count(*) as total, avg(score_final) as average')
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
            ->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value])
            ->whereBetween('dteval', [$from, $to])
            ->when($filters['queue_id'] ?? null, fn ($query, $value) => $query->where('queue_id', $value))
            ->when($filters['employee_id'] ?? null, fn ($query, $value) => $query->where('employee_id', $value))
            ->when($filters['evaluator_id'] ?? null, fn ($query, $value) => $query->where('evaluator_id', $value))
            ->when($filters['team_id'] ?? null, fn ($query, $value) => $query->whereHas('employee', fn ($employee) => $employee->where('team_id', $value)))
            ->when($filters['channel_id'] ?? null, fn ($query, $value) => $query->whereHas('queue', fn ($queue) => $queue->where('channel_id', $value)))
            ->count();

        $available = $this->findEligible->buildQuery(array_filter([
            'queue_id' => $filters['queue_id'] ?? null,
            'employee_id' => $filters['employee_id'] ?? null,
            'date_from' => $from,
            'date_to' => $to,
        ], fn ($value) => $value !== null && $value !== ''))->count();

        $pendingToComplete = max(0, $planned - $completed);
        $pendingToStart = max(0, $planned - $completed - $inProgress);
        $overcompliance = max(0, $completed - $planned);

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
            'compliance' => $planned > 0 ? (int) round(($completed / $planned) * 100) : null,
            'with_red_flags' => $withRedFlags,
            'feedback_pending' => $feedbackPending,
            'queue_distribution' => $queueDistribution,
            'team_distribution' => $teamDistribution,
            'top_failed_criteria' => $topFailedCriteria,
            'trend' => $trend,
            'alerts' => $this->alerts($filters),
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
    private function alerts(array $filters): array
    {
        $alerts = [];

        $overdue = Evaluation::query()
            ->operational()
            ->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->when($filters['queue_id'] ?? null, fn ($query, $value) => $query->where('queue_id', $value))
            ->count();

        if ($overdue > 0) {
            $alerts[] = ['label' => 'Evaluaciones vencidas', 'value' => (string) $overdue, 'level' => 'red'];
        }

        $critical = Evaluation::query()
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->where('has_redflag', true)
            ->whereBetween('dteval', [now()->subDays(7)->toDateString(), now()->toDateString()])
            ->count();

        if ($critical > 0) {
            $alerts[] = ['label' => 'Hallazgos críticos (7 días)', 'value' => (string) $critical, 'level' => 'amber'];
        }

        $pendingFeedback = Evaluation::query()
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->where('feedback_status', FeedbackStatus::None->value)
            ->count();

        if ($pendingFeedback > 0) {
            $alerts[] = ['label' => 'Feedback pendiente', 'value' => (string) $pendingFeedback, 'level' => 'amber'];
        }

        return $alerts;
    }
}
