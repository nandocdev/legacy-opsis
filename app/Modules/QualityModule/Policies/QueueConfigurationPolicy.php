<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;

class QueueConfigurationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('quality.criteria.view');
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionTo('quality.queues.manage');
    }
}
