<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Services\QualityAccessService;

class CoachingSessionPolicy
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('quality.coaching.view');
    }

    public function view(User $user, CoachingSession $session): bool
    {
        $employee = $session->relationLoaded('employee') ? $session->employee : $session->employee()->first();

        if ($employee?->user_id !== null && $employee->user_id === $user->id) {
            return true;
        }

        if ($session->relationLoaded('evaluation') ? $session->evaluation?->evaluator_id === $user->id : $session->evaluation()->where('evaluator_id', $user->id)->exists()) {
            return true;
        }

        if (! $user->hasPermissionTo('quality.coaching.view')) {
            return false;
        }

        return $this->access->canAccessEmployee($user, $session->relationLoaded('employee') ? $session->employee : $session->employee()->first())
            || $session->owner_id === $user->id;
    }

    public function create(User $user, Evaluation $evaluation): bool
    {
        return $user->hasPermissionTo('quality.coaching.manage')
            && $evaluation->status === EvaluationStatus::Completed
            && $this->access->canAccessEmployee($user, $evaluation->employee);
    }

    public function update(User $user, CoachingSession $session): bool
    {
        return $this->manage($user, $session) && $session->status->isEditable();
    }

    public function schedule(User $user, CoachingSession $session): bool
    {
        return $this->manage($user, $session) && $session->status->isEditable();
    }

    public function complete(User $user, CoachingSession $session): bool
    {
        return $this->manage($user, $session) && $session->status->isEditable();
    }

    public function cancel(User $user, CoachingSession $session): bool
    {
        return $this->manage($user, $session) && $session->status->isEditable();
    }

    public function close(User $user, CoachingSession $session): bool
    {
        return $this->manage($user, $session)
            && in_array($session->status, [
                CoachingStatus::Completed,
                CoachingStatus::FollowUpPending,
            ], true);
    }

    public function followUp(User $user, CoachingSession $session): bool
    {
        return $this->manage($user, $session)
            && in_array($session->status, [
                CoachingStatus::Completed,
                CoachingStatus::FollowUpPending,
            ], true);
    }

    public function createCommitment(User $user, CoachingSession $session): bool
    {
        return $this->manage($user, $session) && $session->status->isOpen();
    }

    private function manage(User $user, CoachingSession $session): bool
    {
        return $user->hasPermissionTo('quality.coaching.manage')
            && ($this->access->canAccessEmployee($user, $session->relationLoaded('employee') ? $session->employee : $session->employee()->first())
                || $session->owner_id === $user->id);
    }
}
