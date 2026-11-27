<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Repositories;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Services\QualityAccessService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class CalibrationRepository
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    /**
     * @param  array{search?: string|null, status?: string|null, type?: string|null, facilitator_id?: int|null, participant_id?: int|null, employee_id?: int|null, queue_id?: int|null, date_from?: string|null, date_to?: string|null}  $filters
     */
    public function paginate(array $filters, User $viewer, int $perPage = 15): LengthAwarePaginator
    {
        $query = CalibrationSession::with([
            'employee.team',
            'queue',
            'formVersion.form',
            'sourceEvaluation',
            'facilitator',
        ])->withCount([
            'participants',
            'submittedParticipants',
            'eligibleParticipants',
        ]);

        $this->scopeVisibleTo($query, $viewer);

        $query->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['facilitator_id'] ?? null, fn ($q, $id) => $q->where('facilitator_id', $id))
            ->when($filters['participant_id'] ?? null, fn ($q, $id) => $q->whereHas('participants', fn ($participant) => $participant->where('user_id', $id)))
            ->when($filters['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))
            ->when($filters['queue_id'] ?? null, fn ($q, $id) => $q->where('queue_id', $id))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('scheduled_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('scheduled_at', '<=', $date))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'ilike', "%{$search}%")
                        ->orWhere('title', 'ilike', "%{$search}%")
                        ->orWhereHas('employee', fn ($employee) => $employee
                            ->where('first_name', 'ilike', "%{$search}%")
                            ->orWhere('last_name', 'ilike', "%{$search}%")
                            ->orWhere('username', 'ilike', "%{$search}%"))
                        ->orWhereHas('facilitator', fn ($facilitator) => $facilitator->where('name', 'ilike', "%{$search}%"));
                });
            });

        return $query->latest('created_at')->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{draft: int, scheduled: int, in_progress: int, reviewing: int, completed: int}
     */
    public function counts(User $viewer, array $filters = []): array
    {
        $query = CalibrationSession::query();
        $this->scopeVisibleTo($query, $viewer);

        return [
            'draft' => (clone $query)->where('status', CalibrationSessionStatus::Draft->value)->count(),
            'scheduled' => (clone $query)->where('status', CalibrationSessionStatus::Scheduled->value)->count(),
            'in_progress' => (clone $query)->where('status', CalibrationSessionStatus::InProgress->value)->count(),
            'reviewing' => (clone $query)->where('status', CalibrationSessionStatus::Reviewing->value)->count(),
            'completed' => (clone $query)->where('status', CalibrationSessionStatus::Completed->value)->count(),
        ];
    }

    private function scopeVisibleTo(Builder $query, User $viewer): void
    {
        if ($this->access->hasGlobalScope($viewer)) {
            return;
        }

        $teamIds = $this->access->teamIdsFor($viewer);
        $canSeeTeam = $viewer->hasAnyRole(['supervisor', 'coordinator', 'quality-supervisor']);

        $query->where(function ($sub) use ($viewer, $teamIds, $canSeeTeam) {
            $sub->where('facilitator_id', $viewer->id)
                ->orWhere('created_by', $viewer->id)
                ->orWhereHas('participants', fn ($participant) => $participant->where('user_id', $viewer->id));

            if ($canSeeTeam) {
                $sub->orWhereHas('employee', fn ($employee) => $employee->whereIn('team_id', $teamIds));
            }
        });
    }
}
