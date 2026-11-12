<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\DTOs\AssignEmployeeToTeamDTO;
use App\Modules\PersonnelModule\DTOs\TransferEmployeeToTeamDTO;
use App\Modules\PersonnelModule\Models\TeamMember;
use Illuminate\Database\QueryException;
use RuntimeException;

/**
 * Asigna un empleado a un equipo creando un registro en team_members.
 *
 * Delega en TransferEmployeeToTeamAction (escritor canónico de la
 * pertenencia). Idempotente: si el empleado ya está en el equipo destino,
 * retorna la membresía activa sin cambios.
 *
 * @throws QueryException
 */
class AssignEmployeeToTeamAction
{
    /**
     * Ejecuta la asignación del empleado al equipo.
     *
     * @param  AssignEmployeeToTeamDTO  $dto  Datos validados de la asignación
     * @return TeamMember Registro de asignación creado
     */
    public function execute(AssignEmployeeToTeamDTO $dto): TeamMember
    {
        $membership = app(TransferEmployeeToTeamAction::class)->execute(
            TransferEmployeeToTeamDTO::fromArray([
                'employee_id' => $dto->employee_id,
                'team_id' => $dto->team_id,
                'joined_at' => $dto->joined_at,
                'left_at' => $dto->left_at,
            ])
        );

        if ($membership === null) {
            throw new RuntimeException('La transferencia no retornó membresía para un equipo destino.');
        }

        return $membership;
    }
}
