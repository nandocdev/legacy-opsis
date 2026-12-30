<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;

class ReleaseAnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ReleaseAnnouncement $release): bool
    {
        if ($release->isPublished()) {
            return true;
        }

        return $user->can('admin.system');
    }

    public function manage(User $user): bool
    {
        return $user->can('admin.system');
    }

    public function create(User $user): bool
    {
        return $user->can('admin.system');
    }

    public function update(User $user, ReleaseAnnouncement $release): bool
    {
        return $user->can('admin.system');
    }

    public function publish(User $user, ReleaseAnnouncement $release): bool
    {
        return $user->can('admin.system');
    }

    public function archive(User $user, ReleaseAnnouncement $release): bool
    {
        return $user->can('admin.system');
    }
}
