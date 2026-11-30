<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;

class OrganizationalUnitResponsibilityPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasAny($user, ['organizational_units.viewAny', 'directorates.viewAny', 'departments.viewAny']);
    }

    public function view(User $user, ?OrganizationalUnitResponsibility $responsibility = null): bool
    {
        return $this->viewAny($user);
    }

    public function assign(User $user): bool
    {
        return $this->hasAny($user, ['organizational_units.update', 'directorates.update', 'departments.update']);
    }

    public function change(User $user, ?OrganizationalUnitResponsibility $responsibility = null): bool
    {
        return $this->assign($user);
    }

    public function end(User $user, ?OrganizationalUnitResponsibility $responsibility = null): bool
    {
        return $this->assign($user);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function hasAny(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }
}
