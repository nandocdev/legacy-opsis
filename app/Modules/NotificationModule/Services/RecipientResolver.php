<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Services;

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\DTOs\RecipientReferences;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use Illuminate\Database\Eloquent\Collection;

// NTF-009: Convierte referencias de negocio en usuarios OPSIS elegibles.
// Solo lectura, sin persistencia ni envíos. Elegibilidad: el usuario debe existir
// y estar activo (convención scopeActive). Empleado: no eliminado, activo y con
// user_id válido (sin sustitutos). Equipo: su supervisor (supervisor_id → users.id,
// decisión institucional 2026_08_24); sin fallback a miembros. Duplicados colapsados,
// orden determinista por id. Referencias inexistentes se ignoran (vacío, no excepción).
final class RecipientResolver
{
    /**
     * @return Collection<int, User>
     */
    public function resolve(RecipientReferences $references): Collection
    {
        if ($references->isEmpty()) {
            return new Collection;
        }

        $ids = array_merge(
            $references->userIds,
            $this->employeeUserIds($references->employeeIds),
            $this->teamSupervisorIds($references->teamIds),
        );

        return $this->usersByIds($ids);
    }

    /**
     * @param  array<int>  $userIds
     * @return Collection<int, User>
     */
    public function fromUsers(array $userIds): Collection
    {
        return $this->usersByIds($userIds);
    }

    /**
     * @param  array<int>  $employeeIds
     * @return Collection<int, User>
     */
    public function fromEmployees(array $employeeIds): Collection
    {
        return $this->usersByIds($this->employeeUserIds($employeeIds));
    }

    /**
     * @param  array<int>  $teamIds
     * @return Collection<int, User>
     */
    public function fromTeamSupervisors(array $teamIds): Collection
    {
        return $this->usersByIds($this->teamSupervisorIds($teamIds));
    }

    /**
     * @param  array<int>  $userIds
     * @return Collection<int, User>
     */
    private function usersByIds(array $userIds): Collection
    {
        $ids = array_values(array_unique(array_map(intval(...), $userIds)));

        if ($ids === []) {
            return new Collection;
        }

        return User::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<int>  $employeeIds
     * @return array<int>
     */
    private function employeeUserIds(array $employeeIds): array
    {
        $ids = array_values(array_unique(array_map(intval(...), $employeeIds)));

        if ($ids === []) {
            return [];
        }

        // SoftDeletes excluye eliminados por scope global; sin user_id no hay destinatario.
        return Employee::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->map(intval(...))
            ->all();
    }

    /**
     * @param  array<int>  $teamIds
     * @return array<int>
     */
    private function teamSupervisorIds(array $teamIds): array
    {
        $ids = array_values(array_unique(array_map(intval(...), $teamIds)));

        if ($ids === []) {
            return [];
        }

        return Team::query()
            ->whereIn('id', $ids)
            ->whereNotNull('supervisor_id')
            ->pluck('supervisor_id')
            ->map(intval(...))
            ->all();
    }
}
