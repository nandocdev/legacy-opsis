<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\DTOs\RemoveEmployeeFromTeamDTO;
use App\Modules\PersonnelModule\DTOs\TransferEmployeeToTeamDTO;
use App\Modules\PersonnelModule\Models\TeamMember;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

/**
 * Remueve un empleado de un equipo desactivando su asignación activa.
 *
 * Delega en TransferEmployeeToTeamAction (escritor canónico de la
 * pertenencia), que además sincroniza employees.team_id/parent_id.
 *
 * @throws QueryException
 */
class RemoveEmployeeFromTeamAction
{
    /**
     * Ejecuta la remoción del empleado del equipo.
     *
     * @param  RemoveEmployeeFromTeamDTO  $dto  Datos validados de la remoción
     * @return TeamMember Registro de asignación actualizado
     *
     * @throws ModelNotFoundException Si el empleado no tiene membresía activa en el equipo.
     */
    public function execute(RemoveEmployeeFromTeamDTO $dto): TeamMember
    {
        $active = TeamMember::where('team_id', $dto->team_id)
            ->where('employee_id', $dto->employee_id)
            ->where('is_active', true)
            ->first();

        if ($active === null) {
            throw (new ModelNotFoundException)->setModel(TeamMember::class);
        }

        app(TransferEmployeeToTeamAction::class)->execute(
            TransferEmployeeToTeamDTO::fromArray([
                'employee_id' => $dto->employee_id,
                'team_id' => null,
                'left_at' => $dto->left_at,
            ])
        );

        return $active->refresh();
    }
}
