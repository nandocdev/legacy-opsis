<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\DTOs\UpdateEmployeeDTO;
use App\Modules\PersonnelModule\Events\EmployeeUpdated;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Actualiza un empleado existente en el sistema.
 *
 * @module EmployeesModule
 *
 * @type Action
 *
 * @author GitHub Copilot
 *
 * @created 2026-03-25
 */
class UpdateEmployeeAction
{
    /**
     * Ejecuta la actualización del empleado.
     *
     * @param  Employee  $employee  Empleado a actualizar
     * @param  UpdateEmployeeDTO  $dto  Datos validados para actualizar
     * @return Employee Empleado actualizado
     *
     * @throws QueryException
     */
    public function execute(Employee $employee, UpdateEmployeeDTO $dto): Employee
    {
        return DB::transaction(function () use ($employee, $dto) {
            // Solo actualizar campos que fueron provistos explícitamente en el request
            // Esto permite nulificar campos (parent_id, department_id, etc.) pasando null explícitamente
            $updateData = $dto->getProvidedData();
            unset($updateData['organizational_unit_id']);

            $employee->update($updateData);

            if ($dto->isProvided('organizational_unit_id') && $dto->organizational_unit_id !== null) {
                $currentUnitId = $employee->currentOrganizationalAssignment()->value('organizational_unit_id');
                if ((int) $currentUnitId !== (int) $dto->organizational_unit_id) {
                    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(
                        AssignEmployeeToOrganizationalUnitDTO::fromArray([
                            'employee_id' => $employee->id,
                            'organizational_unit_id' => (int) $dto->organizational_unit_id,
                            'valid_from' => now()->toDateString(),
                            'assigned_by' => Auth::id(),
                            'reason' => 'Actualización de ficha de empleado',
                        ])
                    );
                }
            }

            event(new EmployeeUpdated($employee));

            return $employee->fresh();
        });
    }
}
