<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\DTOs\AssignEmployeesToTeamDTO;
use App\Modules\PersonnelModule\DTOs\TransferEmployeeToTeamDTO;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use Illuminate\Support\Facades\DB;

/**
 * Asigna empleados a un equipo.
 * Maneja bulk assignments y desassignments.
 *
 * Delega cada caso en TransferEmployeeToTeamAction (escritor canónico de la
 * pertenencia), que sincroniza team_members + employees.team_id/parent_id.
 */
class AssignEmployeesToTeamAction
{
    /**
     * Asigna empleados a un equipo.
     */
    public function assign(AssignEmployeesToTeamDTO $dto): void
    {
        Team::findOrFail($dto->teamId);

        DB::transaction(function () use ($dto) {
            $transfer = app(TransferEmployeeToTeamAction::class);

            foreach ($dto->employeeIds as $employeeId) {
                $transfer->execute(TransferEmployeeToTeamDTO::fromArray([
                    'employee_id' => $employeeId,
                    'team_id' => $dto->teamId,
                ]));
            }
        });
    }

    /**
     * Desasigna empleados de un equipo.
     *
     * Solo actúa sobre empleados cuya membresía activa está en el equipo
     * indicado; el resto se omite para no pisar transferencias posteriores.
     */
    public function unassign(AssignEmployeesToTeamDTO $dto): void
    {
        DB::transaction(function () use ($dto) {
            $transfer = app(TransferEmployeeToTeamAction::class);

            foreach ($dto->employeeIds as $employeeId) {
                $active = TeamMember::where('employee_id', $employeeId)
                    ->where('is_active', true)
                    ->first();

                if ($active === null || (int) $active->team_id !== (int) $dto->teamId) {
                    continue;
                }

                $transfer->execute(TransferEmployeeToTeamDTO::fromArray([
                    'employee_id' => $employeeId,
                    'team_id' => null,
                ]));
            }
        });
    }
}
