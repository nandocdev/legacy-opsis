<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Actions;

use App\Modules\CoreModule\DTOs\UserDTO;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Policies\UserPolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Actualiza los datos de un usuario y sincroniza sus roles de forma segura.
 *
 * [RIESGO] Escalada de privilegios: El cambio de roles se valida contra la
 *           jerarquía del actor para evitar que asigne roles superiores.
 * [RIESGO] Inconsistencia de sesión: Al cambiar roles, las sesiones activas
 *           del usuario podrían tardar en reflejar los nuevos permisos si la
 *           caché no se limpia correctamente.
 */
class UpdateUserAction
{
    public function execute(User $actor, User $user, UserDTO $dto): User
    {
        $requestedRoles = array_values(array_unique($dto->roles));

        if ($requestedRoles !== []) {
            $invalidRoles = array_diff(
                $requestedRoles,
                Role::whereIn('name', $requestedRoles)->pluck('name')->all(),
            );

            if ($invalidRoles !== []) {
                throw new \InvalidArgumentException('Roles inválidos: '.implode(', ', $invalidRoles));
            }

            if (! app(UserPolicy::class)->canAssignRoles($actor, $requestedRoles)) {
                throw new AuthorizationException('No puedes asignar un rol de mayor jerarquía.');
            }
        }

        return DB::transaction(function () use ($user, $dto, $requestedRoles) {
            $data = [
                'name' => $dto->name,
                'email' => $dto->email,
                'is_active' => $dto->is_active,
                'force_password_change' => $dto->force_password_change,
            ];

            if (! empty($dto->password)) {
                $data['password'] = Hash::make($dto->password);
                $data['force_password_change'] = false;
            }

            $user->update($data);

            // Sincronización atómica de roles: usa el array completo solicitado.
            // Esto preserva 'agent' si viene en el DTO y elimina solo los que no están.
            if ($requestedRoles !== []) {
                $user->syncRoles($requestedRoles);
            }

            return $user;
        });
    }
}
