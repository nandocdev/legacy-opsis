<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Policies;

use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Controla la autorización administrativa de usuarios basada en RBAC y jerarquía.
 */
class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Determina si el usuario puede listar el staff del sistema.
     */
    public function viewAny(User $authUser): bool
    {
        return $authUser->hasPermissionTo('users.view');
    }

    public function view(User $authUser, User $target): bool
    {
        return $authUser->hasPermissionTo('users.view') || $authUser->id === $target->id;
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasPermissionTo('users.create');
    }

    public function update(User $authUser, User $target): bool
    {
        if (! $authUser->hasPermissionTo('users.edit')) {
            return false;
        }

        // [UC-INT-04] Bloquear acciones fuera de jerarquía organizacional
        // Un usuario no puede editar a alguien con mayor jerarquía (nivel menor)
        return $this->checkHierarchy($authUser, $target);
    }

    public function delete(User $authUser, User $target): bool
    {
        // En este sistema no se borra físicamente, pero el permiso controla SoftDelete
        return $authUser->hasPermissionTo('users.delete') && $this->checkHierarchy($authUser, $target);
    }

    /**
     * Roles que el actor puede asignar (nivel menor o igual al máximo propio).
     *
     * @return Collection<int, Role>
     */
    public function assignableRoles(User $authUser)
    {
        return Role::query()
            ->where('hierarchy_level', '<=', $this->maxHierarchyLevel($authUser))
            ->orderBy('hierarchy_level')
            ->get();
    }

    /**
     * Valida que todos los roles solicitados existan y no superen la jerarquía del actor.
     *
     * @param  array<int, string>  $roleNames
     */
    public function canAssignRoles(User $authUser, array $roleNames): bool
    {
        $roleNames = array_values(array_unique($roleNames));

        if ($roleNames === []) {
            return true;
        }

        $roles = Role::query()->whereIn('name', $roleNames)->get();

        if ($roles->count() !== count($roleNames)) {
            return false;
        }

        $actorLevel = $this->maxHierarchyLevel($authUser);

        return $roles->every(
            fn (Role $role): bool => (int) $role->hierarchy_level <= $actorLevel,
        );
    }

    /**
     * Valida la jerarquía de roles entre el autorizador y el objetivo.
     */
    protected function checkHierarchy(User $authUser, User $target): bool
    {
        if ($authUser->id === $target->id) {
            return true; // Puede editarse a sí mismo
        }

        // Mayor valor de hierarchy_level = mayor autoridad (operator=1 ... admin=99).
        $authMaxHierarchy = $this->maxHierarchyLevel($authUser);
        $targetMaxHierarchy = $this->maxHierarchyLevel($target);

        return $authMaxHierarchy >= $targetMaxHierarchy;
    }

    private function maxHierarchyLevel(User $user): int
    {
        return (int) ($user->roles()->max('hierarchy_level') ?? 0);
    }
}
