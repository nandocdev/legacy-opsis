<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Models\RedFlagCriteria;

class RedFlagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('quality.redflags.view');
    }

    public function view(User $user, RedFlagCriteria $redFlag): bool
    {
        return $user->hasPermissionTo('quality.redflags.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('quality.redflags.manage');
    }

    public function update(User $user, RedFlagCriteria $redFlag): bool
    {
        return $user->hasPermissionTo('quality.redflags.manage');
    }
}
