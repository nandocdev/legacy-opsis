<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Repositories;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluatorAssignment;
use App\Modules\QualityModule\Services\QualityAccessService;
use App\Shared\Contracts\Quality\EvaluationRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class EloquentEvaluationRepository implements EvaluationRepositoryInterface
{
    public function paginated(array $filters, string $sortField = 'dteval', string $sortDirection = 'desc', ?User $viewer = null): LengthAwarePaginator
    {
        $query = Evaluation::query()
            ->operational()
            ->with([
                'queue.channel',
                'employee.team',
                'evaluator',
                'assignedTo',
                'formVersion',
            ]);

        if ($viewer !== null) {
            $query->visibleTo($viewer);
        }

        $scope = $filters['scope'] ?? 'all';

        if ($scope === 'mine' && $viewer !== null) {
            $query->where(function ($sub) use ($viewer) {
                $sub->where('assigned_to', $viewer->id)
                    ->orWhere(function ($unassigned) use ($viewer) {
                        $unassigned->whereNull('assigned_to')
                            ->where('evaluator_id', $viewer->id);
                    });
            });
        }

        if ($scope === 'unassigned') {
            $query->whereNull('assigned_to')
                ->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value]);
        }

        if ($scope === 'overdue') {
            $query->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value])
                ->whereNotNull('due_at')
                ->where('due_at', '<', now());
        }

        if ($scope === 'pending_start') {
            $query->where('status', EvaluationStatus::Pending->value);
        }

        if ($scope === 'assigned_teams' && $viewer !== null) {
            $access = app(QualityAccessService::class);

            if (! $access->hasGlobalScope($viewer)) {
                $today = now()->toDateString();
                $teamIds = EvaluatorAssignment::query()
                    ->where('evaluator_user_id', $viewer->id)
                    ->effectiveOn($today)
                    ->pluck('team_id')
                    ->all();

                // Precedencia: assigned_to activo manda; luego teams asignados.
                $query->where(function ($sub) use ($viewer, $teamIds) {
                    $sub->where('assigned_to', $viewer->id);

                    if ($teamIds !== []) {
                        $sub->orWhereHas('employee', fn ($employee) => $employee->whereIn('team_id', $teamIds));
                    }
                });
            }
        }

        if (! empty($filters['fecha_desde'])) {
            $query->whereDate('dteval', '>=', $filters['fecha_desde']);
        }

        if (! empty($filters['fecha_hasta'])) {
            $query->whereDate('dteval', '<=', $filters['fecha_hasta']);
        }

        if (! empty($filters['queue_id'])) {
            $query->where('queue_id', $filters['queue_id']);
        }

        if (! empty($filters['team_id'])) {
            $query->whereHas('employee', fn ($employee) => $employee->where('team_id', $filters['team_id']));
        }

        if (! empty($filters['evaluator_id'])) {
            $query->where('evaluator_id', $filters['evaluator_id']);
        }

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (! empty($filters['channel_id'])) {
            $query->whereHas('queue', fn ($queue) => $queue->where('channel_id', $filters['channel_id']));
        }

        if (! empty($filters['classification'])) {
            $query->where('classification', $filters['classification']);
        }

        if (array_key_exists('has_redflag', $filters) && $filters['has_redflag'] !== null) {
            $query->where('has_redflag', (bool) $filters['has_redflag']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($sub) use ($search) {
                $sub->where('call_record_id', 'ilike', "%{$search}%")
                    ->orWhereHas('employee', function ($employee) use ($search) {
                        $employee->where('first_name', 'ilike', "%{$search}%")
                            ->orWhere('last_name', 'ilike', "%{$search}%")
                            ->orWhere('username', 'ilike', "%{$search}%")
                            ->orWhere('employee_number', 'ilike', "%{$search}%");
                    })
                    ->orWhereHas('evaluator', fn ($evaluator) => $evaluator->where('name', 'ilike', "%{$search}%"));
            });
        }

        return $query->orderBy($sortField, $sortDirection)
            ->paginate(25);
    }

    public function find(string $id): ?Evaluation
    {
        return Evaluation::with([
            'queue.channel',
            'employee.team',
            'evaluator',
            'callRecord.queue.channel',
            'formVersion.classifications',
            'formVersion.sections.criteria.criteriaVersion.criteria',
            'scores.criteriaVersion.criteria',
            'redFlags.redFlagCriteria',
            'feedbacks.creator',
            'calibrations.creator',
        ])->find($id);
    }

    public function avgScoreByQueue(int $queueId): float
    {
        return (float) (Evaluation::where('queue_id', $queueId)
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->selectRaw('avg(coalesce(score_final, score)) as avg_score')
            ->value('avg_score') ?? 0);
    }

    public function countByStatus(string $status): int
    {
        return Evaluation::query()->operational()->where('status', $status)->count();
    }
}
