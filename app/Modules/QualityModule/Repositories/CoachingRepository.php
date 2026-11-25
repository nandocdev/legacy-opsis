<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Repositories;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Models\CoachingCommitment;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\ImprovementPlan;
use App\Modules\QualityModule\Services\QualityAccessService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class CoachingRepository
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    /**
     * @param  array{search?: string|null, employee_id?: int|null, owner_id?: int|null, team_id?: int|null, queue_id?: int|null, status?: string|null, date_from?: string|null, date_to?: string|null}  $filters
     */
    public function paginateSessions(array $filters, User $viewer, int $perPage = 15): LengthAwarePaginator
    {
        $query = CoachingSession::with([
            'evaluation.queue',
            'employee.team',
            'owner',
            'commitments',
        ])->withCount(['commitments', 'openCommitments', 'followUps']);

        $this->scopeSessions($query, $viewer);
        $this->applySessionFilters($query, $filters);

        return $query->latest('created_at')->paginate($perPage);
    }

    /**
     * @param  array{search?: string|null, employee_id?: int|null, owner_id?: int|null, team_id?: int|null, queue_id?: int|null, status?: string|null, date_from?: string|null, date_to?: string|null, overdue?: bool|null}  $filters
     */
    public function paginateCommitments(array $filters, User $viewer, int $perPage = 15): LengthAwarePaginator
    {
        $query = CoachingCommitment::with(['session.evaluation.queue', 'employee.team', 'owner']);

        $this->scopeCommitments($query, $viewer);

        $query->when($filters['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))
            ->when($filters['owner_id'] ?? null, fn ($q, $id) => $q->where('owner_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['date_from'] ?? $filters['due_from'] ?? null, fn ($q, $date) => $q->whereDate('due_date', '>=', $date))
            ->when($filters['date_to'] ?? $filters['due_to'] ?? null, fn ($q, $date) => $q->whereDate('due_date', '<=', $date))
            ->when($filters['overdue'] ?? false, fn ($q) => $q->overdue())
            ->when($filters['team_id'] ?? null, fn ($q, $teamId) => $q->whereHas('employee', fn ($e) => $e->where('team_id', $teamId)))
            ->when($filters['queue_id'] ?? null, fn ($q, $queueId) => $q->whereHas('session.evaluation', fn ($e) => $e->where('queue_id', $queueId)))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('description', 'ilike', "%{$search}%")
                        ->orWhereHas('employee', fn ($e) => $e->where('first_name', 'ilike', "%{$search}%")
                            ->orWhere('last_name', 'ilike', "%{$search}%")
                            ->orWhere('username', 'ilike', "%{$search}%"))
                        ->orWhereHas('owner', fn ($u) => $u->where('name', 'ilike', "%{$search}%"));
                });
            });

        return $query->orderBy('due_date')->paginate($perPage);
    }

    /**
     * @param  array{search?: string|null, employee_id?: int|null, owner_id?: int|null, team_id?: int|null, status?: string|null, date_from?: string|null, date_to?: string|null, overdue?: bool|null}  $filters
     */
    public function paginatePlans(array $filters, User $viewer, int $perPage = 15): LengthAwarePaginator
    {
        $query = ImprovementPlan::with(['employee.team', 'owner'])
            ->withCount(['evaluations', 'sessions', 'actions', 'verifications']);

        $this->scopePlans($query, $viewer);

        $query->when($filters['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))
            ->when($filters['owner_id'] ?? null, fn ($q, $id) => $q->where('owner_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('due_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('due_date', '<=', $date))
            ->when($filters['team_id'] ?? null, fn ($q, $teamId) => $q->whereHas('employee', fn ($e) => $e->where('team_id', $teamId)))
            ->when($filters['overdue'] ?? false, fn ($q) => $q->where('status', ImprovementPlanStatus::Active->value)
                ->whereDate('due_date', '<', now()->toDateString()))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'ilike', "%{$search}%")
                        ->orWhere('objective', 'ilike', "%{$search}%")
                        ->orWhereHas('employee', fn ($e) => $e->where('first_name', 'ilike', "%{$search}%")
                            ->orWhere('last_name', 'ilike', "%{$search}%")
                            ->orWhere('username', 'ilike', "%{$search}%"))
                        ->orWhereHas('owner', fn ($u) => $u->where('name', 'ilike', "%{$search}%"));
                });
            });

        return $query->latest('created_at')->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{pending: int, scheduled: int, follow_up: int, overdue: int, active_plans: int}
     */
    public function counts(User $viewer, array $filters = []): array
    {
        $sessions = CoachingSession::query();
        $this->scopeSessions($sessions, $viewer);
        $this->applySessionFilters($sessions, $filters);

        $commitments = CoachingCommitment::query();
        $this->scopeCommitments($commitments, $viewer);

        $plans = ImprovementPlan::query();
        $this->scopePlans($plans, $viewer);

        return [
            'pending' => (clone $sessions)->where('status', CoachingStatus::Pending->value)->count(),
            'scheduled' => (clone $sessions)->where('status', CoachingStatus::Scheduled->value)->count(),
            'follow_up' => (clone $sessions)->where('status', CoachingStatus::FollowUpPending->value)->count(),
            'overdue' => (clone $commitments)->overdue()->count(),
            'active_plans' => (clone $plans)->where('status', ImprovementPlanStatus::Active->value)->count(),
            'overdue_plans' => (clone $plans)->where('status', ImprovementPlanStatus::Active->value)
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
        ];
    }

    private function applySessionFilters(Builder $query, array $filters): void
    {
        $query->when($filters['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))
            ->when($filters['owner_id'] ?? null, fn ($q, $id) => $q->where('owner_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['team_id'] ?? null, fn ($q, $teamId) => $q->whereHas('employee', fn ($e) => $e->where('team_id', $teamId)))
            ->when($filters['queue_id'] ?? null, fn ($q, $queueId) => $q->whereHas('evaluation', fn ($e) => $e->where('queue_id', $queueId)))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('scheduled_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('scheduled_at', '<=', $date))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereHas('employee', fn ($e) => $e->where('first_name', 'ilike', "%{$search}%")
                        ->orWhere('last_name', 'ilike', "%{$search}%")
                        ->orWhere('username', 'ilike', "%{$search}%"))
                        ->orWhereHas('owner', fn ($u) => $u->where('name', 'ilike', "%{$search}%"));
                });
            });
    }

    private function scopeSessions(Builder $query, User $viewer): void
    {
        if ($this->access->hasGlobalScope($viewer)) {
            return;
        }

        $teamIds = $this->access->teamIdsFor($viewer);

        $query->where(function ($sub) use ($viewer, $teamIds) {
            $sub->where('owner_id', $viewer->id)
                ->orWhereHas('employee', fn ($employee) => $employee
                    ->where('user_id', $viewer->id)
                    ->orWhereIn('team_id', $teamIds));
        });
    }

    private function scopeCommitments(Builder $query, User $viewer): void
    {
        if ($this->access->hasGlobalScope($viewer)) {
            return;
        }

        $teamIds = $this->access->teamIdsFor($viewer);

        $query->where(function ($sub) use ($viewer, $teamIds) {
            $sub->where('owner_id', $viewer->id)
                ->orWhereHas('employee', fn ($employee) => $employee
                    ->where('user_id', $viewer->id)
                    ->orWhereIn('team_id', $teamIds));
        });
    }

    private function scopePlans(Builder $query, User $viewer): void
    {
        if ($this->access->hasGlobalScope($viewer)) {
            return;
        }

        $teamIds = $this->access->teamIdsFor($viewer);

        $query->where(function ($sub) use ($viewer, $teamIds) {
            $sub->where('owner_id', $viewer->id)
                ->orWhereHas('employee', fn ($employee) => $employee
                    ->where('user_id', $viewer->id)
                    ->orWhereIn('team_id', $teamIds));
        });
    }
}
