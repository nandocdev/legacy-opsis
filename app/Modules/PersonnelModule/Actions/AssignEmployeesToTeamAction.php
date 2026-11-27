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
     * Asigna empleados a un equipo, en chunks de 100 por transacción.
     *
     * @return int Cantidad de empleados procesados.
     */
    public function assign(AssignEmployeesToTeamDTO $dto): int
    {
        Team::findOrFail($dto->teamId);

        $joinedAt = $dto->joinedAt ?? now()->format('Y-m-d');
        $processed = 0;

        foreach (array_chunk($dto->employeeIds, 100) as $chunk) {
            DB::transaction(function () use ($dto, $chunk, $joinedAt, &$processed) {
                $transfer = app(TransferEmployeeToTeamAction::class);

                foreach ($chunk as $employeeId) {
                    $transfer->execute(TransferEmployeeToTeamDTO::fromArray([
                        'employee_id' => $employeeId,
                        'team_id' => $dto->teamId,
                        'joined_at' => $joinedAt,
                    ]));

                    $processed++;
                }
            });
        }

        return $processed;
    }

    /**
     * Desasigna empleados de un equipo, en chunks de 100 por transacción.
     *
     * Solo actúa sobre empleados cuya membresía activa está en el equipo
     * indicado; el resto se omite para no pisar transferencias posteriores.
     *
     * @return int Cantidad de empleados procesados.
     */
    public function unassign(AssignEmployeesToTeamDTO $dto): int
    {
        $joinedAt = $dto->joinedAt ?? now()->format('Y-m-d');
        $processed = 0;

        foreach (array_chunk($dto->employeeIds, 100) as $chunk) {
            DB::transaction(function () use ($dto, $chunk, $joinedAt, &$processed) {
                $transfer = app(TransferEmployeeToTeamAction::class);

                foreach ($chunk as $employeeId) {
                    $active = TeamMember::where('employee_id', $employeeId)
                        ->where('is_active', true)
                        ->first();

                    if ($active === null || (int) $active->team_id !== (int) $dto->teamId) {
                        continue;
                    }

                    $transfer->execute(TransferEmployeeToTeamDTO::fromArray([
                        'employee_id' => $employeeId,
                        'team_id' => null,
                        'joined_at' => $joinedAt,
                    ]));

                    $processed++;
                }
            });
        }

        return $processed;
    }
}
