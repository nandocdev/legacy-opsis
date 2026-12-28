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
use Illuminate\Support\Str;

/**
 * Crea un usuario institucional con roles y permisos básicos.
 *
 * [UC-INT-05] Registro de auditoría (disparado vía Observer)
 * [RIESGO] Debilidad de contraseña — mitigado por PasswordValidationRules institucional
 * [RIESGO] Duplicidad de Email — mitigado por Rule::unique en profileRules()
 */
class CreateUserAction
{
    public function execute(User $actor, UserDTO $dto): User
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

        return DB::transaction(function () use ($dto, $requestedRoles) {
            $user = User::create([
                'name' => $dto->name,
                'email' => $dto->email,
                'password' => Hash::make($dto->password ?? Str::random(12)),
                'is_active' => $dto->is_active,
                'force_password_change' => $dto->force_password_change,
            ]);

            // Asignación de roles de Spatie
            if ($requestedRoles !== []) {
                $user->assignRole($requestedRoles);
            } else {
                // [UC-INT-01] Rol por defecto si ninguno especificado
                $user->assignRole('agent');
            }

            // [UC-INT-05] Registro de auditoría (disparado vía Observer created())
            // El trait Auditable::bootAuditable() dispara el log automáticamente

            return $user;
        });
    }
}
