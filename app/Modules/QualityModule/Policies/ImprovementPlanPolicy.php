<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Models\ImprovementPlan;
use App\Modules\QualityModule\Services\QualityAccessService;

class ImprovementPlanPolicy
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('quality.coaching.view');
    }

    public function view(User $user, ImprovementPlan $plan): bool
    {
        $employee = $plan->relationLoaded('employee') ? $plan->employee : $plan->employee()->first();

        if ($employee?->user_id !== null && $employee->user_id === $user->id) {
            return true;
        }

        if ($plan->evaluations()->where('evaluator_id', $user->id)->exists()) {
            return true;
        }

        if (! $user->hasPermissionTo('quality.coaching.view')) {
            return false;
        }

        return $this->access->canAccessEmployee($user, $plan->employee)
            || $plan->owner_id === $user->id;
    }

    public function create(User $user, ?Employee $employee = null): bool
    {
        return $user->hasPermissionTo('quality.coaching.manage')
            && ($employee === null || $this->access->canAccessEmployee($user, $employee));
    }

    public function update(User $user, ImprovementPlan $plan): bool
    {
        return $this->manage($user, $plan) && $plan->status->isOpen();
    }

    public function activate(User $user, ImprovementPlan $plan): bool
    {
        return $this->manage($user, $plan) && $plan->status === ImprovementPlanStatus::Draft;
    }

    public function complete(User $user, ImprovementPlan $plan): bool
    {
        return $this->manage($user, $plan) && $plan->status === ImprovementPlanStatus::Active;
    }

    public function fail(User $user, ImprovementPlan $plan): bool
    {
        return $this->manage($user, $plan) && $plan->status === ImprovementPlanStatus::Active;
    }

    public function cancel(User $user, ImprovementPlan $plan): bool
    {
        return $this->manage($user, $plan) && $plan->status->isOpen();
    }

    public function recordFollowUp(User $user, ImprovementPlan $plan): bool
    {
        return $this->manage($user, $plan) && $plan->status->isOpen();
    }

    public function verify(User $user, ImprovementPlan $plan): bool
    {
        return $this->manage($user, $plan) && $plan->status === ImprovementPlanStatus::Active;
    }

    private function manage(User $user, ImprovementPlan $plan): bool
    {
        return $user->hasPermissionTo('quality.coaching.manage')
            && ($this->access->canAccessEmployee($user, $plan->relationLoaded('employee') ? $plan->employee : $plan->employee()->first())
                || $plan->owner_id === $user->id);
    }
}
