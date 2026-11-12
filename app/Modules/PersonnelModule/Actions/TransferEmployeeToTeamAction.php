<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\DTOs\TransferEmployeeToTeamDTO;
use App\Modules\PersonnelModule\Events\EmployeeUpdated;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Transfiere un empleado a un equipo (o lo deja sin equipo).
 *
 * Escritor único de la pertenencia: cierra la membresía activa previa en
 * team_members, crea la nueva y sincroniza el caché denormalizado
 * employees.team_id / parent_id dentro de la misma transacción.
 *
 * Nota: team_members no tiene columna de motivo; $dto->reason se acepta por
 * compatibilidad de API y queda reservado para auditoría futura (no persiste).
 *
 * @throws ModelNotFoundException
 * @throws QueryException
 */
class TransferEmployeeToTeamAction
{
    /**
     * Ejecuta la transferencia.
     *
     * @param  TransferEmployeeToTeamDTO  $dto  Datos validados de la transferencia
     * @return TeamMember|null Membresía activa resultante (null si quedó sin equipo)
     */
    public function execute(TransferEmployeeToTeamDTO $dto): ?TeamMember
    {
        return DB::transaction(function () use ($dto) {
            $employee = Employee::lockForUpdate()->findOrFail($dto->employeeId);

            $team = $dto->teamId !== null ? Team::findOrFail($dto->teamId) : null;

            $active = TeamMember::where('employee_id', $employee->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            // Idempotencia: ya pertenece al equipo destino, sin cambios.
            if ($active !== null && $team !== null && (int) $active->team_id === (int) $team->id) {
                return $active;
            }

            if ($active !== null) {
                $active->update([
                    'is_active' => false,
                    'left_at' => $dto->leftAt ?? $dto->joinedAt,
                ]);
            }

            if ($team === null) {
                $employee->update([
                    'team_id' => null,
                    'parent_id' => null,
                ]);

                event(new EmployeeUpdated($employee->fresh()));

                return null;
            }

            // Puente supervisor: Team.supervisor_id es users.id,
            // Employee.parent_id es employees.id.
            $employee->update([
                'team_id' => $team->id,
                'parent_id' => $this->expectedParentIdForTeam($team->id, (int) $employee->id),
            ]);

            $membership = TeamMember::updateOrCreate(
                [
                    'team_id' => $team->id,
                    'employee_id' => $employee->id,
                    'joined_at' => $dto->joinedAt,
                ],
                [
                    'left_at' => null,
                    'is_active' => true,
                ]
            );

            event(new EmployeeUpdated($employee->fresh()));

            return $membership;
        });
    }

    /**
     * Repara el caché denormalizado desde la membresía activa (autoridad).
     *
     * No toca el historial: solo alinea employees.team_id/parent_id.
     * Usado por personnel:verify-team-membership --fix.
     *
     * @return bool true si corrigió alguna divergencia.
     */
    public function syncDenormalized(Employee $employee): bool
    {
        $active = TeamMember::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->first();

        $expectedTeamId = $active?->team_id;
        $expectedParentId = $active?->team_id
            ? $this->expectedParentIdForTeam((int) $active->team_id, (int) $employee->id)
            : null;

        if ($employee->team_id === $expectedTeamId && $employee->parent_id === $expectedParentId) {
            return false;
        }

        $employee->update([
            'team_id' => $expectedTeamId,
            'parent_id' => $expectedParentId,
        ]);

        event(new EmployeeUpdated($employee->fresh()));

        return true;
    }

    /**
     * parent_id esperado según el supervisor del equipo (puente users.id → employees.id).
     */
    private function expectedParentIdForTeam(int $teamId, int $employeeId): ?int
    {
        $supervisorUserId = Team::where('id', $teamId)->value('supervisor_id');

        if (! $supervisorUserId) {
            return null;
        }

        $supervisorEmployeeId = (int) (Employee::where('user_id', $supervisorUserId)->value('id') ?? 0);

        return ($supervisorEmployeeId && $supervisorEmployeeId !== $employeeId) ? $supervisorEmployeeId : null;
    }
}
