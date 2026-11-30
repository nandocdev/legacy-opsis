<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Actions;

use App\Modules\OrganizationModule\DTOs\PositionDTO;
use App\Modules\OrganizationModule\Events\PositionUpdated;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\Position;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Actualiza una posición existente en el sistema.
 *
 * @throws QueryException
 */
class UpdatePositionAction
{
    /**
     * Ejecuta la actualización de la posición.
     *
     * @param  Position  $position  Posición a actualizar
     * @param  PositionDTO  $dto  Datos validados para la actualización
     * @return Position Posición actualizada y persistida
     */
    public function execute(Position $position, PositionDTO $dto): Position
    {
        $organizationalUnitId = $dto->organizational_unit_id;
        if ($organizationalUnitId !== null) {
            OrganizationalUnit::findOrFail($organizationalUnitId);
        }

        if ($dto->department_id !== null) {
            Department::findOrFail($dto->department_id);

            if ($organizationalUnitId === null) {
                $organizationalUnitId = OrganizationalUnit::query()
                    ->whereRaw("metadata->>'legacy_table' = 'departments'")
                    ->whereRaw("(metadata->>'legacy_id')::bigint = ?", [$dto->department_id])
                    ->value('id');
            }
        }

        return DB::transaction(function () use ($position, $dto, $organizationalUnitId) {
            $position->update([
                'name' => $dto->name,
                'position_code' => $dto->position_code,
                'description' => $dto->description,
                'department_id' => $dto->department_id,
                'organizational_unit_id' => $organizationalUnitId,
                'is_active' => $dto->is_active,
                'salary' => $dto->salary,
            ]);

            event(new PositionUpdated($position));

            return $position->fresh(['organizationalUnit', 'department.directorate']);
        });
    }
}
