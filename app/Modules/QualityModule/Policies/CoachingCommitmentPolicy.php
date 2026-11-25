<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Models\CoachingCommitment;
use App\Modules\QualityModule\Services\QualityAccessService;

class CoachingCommitmentPolicy
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    public function view(User $user, CoachingCommitment $commitment): bool
    {
        $employee = $commitment->relationLoaded('employee') ? $commitment->employee : $commitment->employee()->first();

        if ($employee?->user_id !== null && $employee->user_id === $user->id) {
            return true;
        }

        return $user->hasPermissionTo('quality.coaching.view')
            && $this->access->canAccessEmployee($user, $commitment->relationLoaded('employee') ? $commitment->employee : $commitment->employee()->first());
    }

    public function update(User $user, CoachingCommitment $commitment): bool
    {
        return $this->manage($user, $commitment);
    }

    public function updateStatus(User $user, CoachingCommitment $commitment): bool
    {
        return $this->manage($user, $commitment);
    }

    public function recordProgress(User $user, CoachingCommitment $commitment): bool
    {
        return $this->manage($user, $commitment);
    }

    private function manage(User $user, CoachingCommitment $commitment): bool
    {
        return $user->hasPermissionTo('quality.coaching.manage')
            && ($this->access->canAccessEmployee($user, $commitment->employee)
                || $commitment->owner_id === $user->id);
    }
}
