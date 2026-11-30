<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;

class UserOrganizationalScopePolicy
{
    public function viewAny(User $authUser): bool
    {
        return $authUser->can('organizational_scopes.viewAny')
            || $authUser->can('users.view')
            || $authUser->can('roles.view');
    }

    public function view(User $authUser, UserOrganizationalScope $scope): bool
    {
        return $this->viewAny($authUser);
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('organizational_scopes.manage')
            || $authUser->can('users.edit')
            || $authUser->can('roles.edit');
    }

    public function update(User $authUser, ?UserOrganizationalScope $scope = null): bool
    {
        return $this->create($authUser);
    }

    public function delete(User $authUser, ?UserOrganizationalScope $scope = null): bool
    {
        return $this->create($authUser);
    }
}
