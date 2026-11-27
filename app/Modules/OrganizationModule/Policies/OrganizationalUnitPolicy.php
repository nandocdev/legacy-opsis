<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;

class OrganizationalUnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasAny($user, ['organizational_units.viewAny', 'directorates.viewAny', 'departments.viewAny']);
    }

    public function view(User $user, ?OrganizationalUnit $unit = null): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->hasAny($user, ['organizational_units.create', 'directorates.create', 'departments.create']);
    }

    public function update(User $user, ?OrganizationalUnit $unit = null): bool
    {
        return $this->hasAny($user, ['organizational_units.update', 'directorates.update', 'departments.update']);
    }

    public function delete(User $user, ?OrganizationalUnit $unit = null): bool
    {
        return $this->hasAny($user, ['organizational_units.delete', 'directorates.delete', 'departments.delete']);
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
