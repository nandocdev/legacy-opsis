<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Models\ManualInteraction;

class ManualInteractionPolicy
{
    public function view(User $user, ManualInteraction $manual): bool
    {
        if ($user->hasAnyPermission(['quality.access.all', 'quality.assignments.manage'])) {
            return true;
        }

        if ($user->hasPermissionTo('quality.coaching.view') && $user->hasPermissionTo('quality.evaluations.view')) {
            return true;
        }

        return (int) $manual->extracted_by_user_id === (int) $user->id;
    }

    public function viewClip(User $user, ManualInteraction $manual): bool
    {
        return $this->view($user, $manual);
    }

    public function update(User $user, ManualInteraction $manual): bool
    {
        return $user->hasAnyPermission(['quality.assignments.manage', 'quality.access.all'])
            || (int) $manual->extracted_by_user_id === (int) $user->id;
    }
}
