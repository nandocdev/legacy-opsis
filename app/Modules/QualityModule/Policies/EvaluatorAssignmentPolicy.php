<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Models\EvaluatorAssignment;

class EvaluatorAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['quality.assignments.view', 'quality.access.all']);
    }

    public function view(User $user, EvaluatorAssignment $assignment): bool
    {
        if ($user->hasPermissionTo('quality.access.all')) {
            return true;
        }

        if (! $user->hasPermissionTo('quality.assignments.view')) {
            return false;
        }

        return $assignment->evaluator_user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyPermission(['quality.assignments.manage', 'quality.access.all']);
    }

    public function update(User $user, EvaluatorAssignment $assignment): bool
    {
        return $user->hasAnyPermission(['quality.assignments.manage', 'quality.access.all']);
    }

    public function delete(User $user, EvaluatorAssignment $assignment): bool
    {
        return $user->hasAnyPermission(['quality.assignments.manage', 'quality.access.all']);
    }
}
