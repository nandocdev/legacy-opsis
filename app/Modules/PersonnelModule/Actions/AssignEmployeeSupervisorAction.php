<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\Events\EmployeeSupervisorAssigned;
use App\Modules\PersonnelModule\Events\EmployeeSupervisorChanged;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use Illuminate\Support\Facades\DB;

class AssignEmployeeSupervisorAction
{
    public function execute(AssignEmployeeSupervisorDTO $dto): EmployeeSupervisor
    {
        if ($dto->employeeId === $dto->supervisorEmployeeId) {
            throw PersonnelDomainException::selfSupervision();
        }

        $previousSupervisorId = null;
        $changed = false;

        $record = DB::transaction(function () use ($dto, &$previousSupervisorId, &$changed): EmployeeSupervisor {
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(?)', [crc32('employee_supervisors_hierarchy')]);
            }

            Employee::query()->lockForUpdate()->findOrFail($dto->employeeId);
            $supervisor = Employee::query()->findOrFail($dto->supervisorEmployeeId);

            if (! $supervisor->is_active) {
                throw PersonnelDomainException::inactiveSupervisor($dto->supervisorEmployeeId);
            }

            // Verificar que el supervisor propuesto no sea subordinado directo o indirecto del empleado (evitar ciclos)
            $wouldCycle = $this->wouldCreateCycle($dto->employeeId, $dto->supervisorEmployeeId);
            if ($wouldCycle) {
                throw PersonnelDomainException::supervisionCycleDetected();
            }

            $current = EmployeeSupervisor::query()
                ->where('employee_id', $dto->employeeId)
                ->whereNull('valid_until')
                ->lockForUpdate()
                ->first();

            app(CheckNepotismAction::class)->assertNoImpediment($dto->supervisorEmployeeId, $dto->employeeId);

            if ($current !== null && (int) $current->supervisor_employee_id === $dto->supervisorEmployeeId) {
                return $current;
            }

            if ($current !== null) {
                $from = $current->valid_from->toDateString();
                if ($dto->validFrom < $from) {
                    throw PersonnelDomainException::invalidDateRange($from, $dto->validFrom);
                }

                $previousSupervisorId = (int) $current->supervisor_employee_id;
                $current->update(['valid_until' => $dto->validFrom]);
            }

            $changed = true;

            return EmployeeSupervisor::query()->create([
                'employee_id' => $dto->employeeId,
                'supervisor_employee_id' => $dto->supervisorEmployeeId,
                'valid_from' => $dto->validFrom,
                'valid_until' => null,
                'assigned_by' => $dto->assignedBy,
            ]);
        });

        if ($changed) {
            if ($previousSupervisorId !== null) {
                event(new EmployeeSupervisorChanged(
                    employeeId: $dto->employeeId,
                    previousSupervisorEmployeeId: $previousSupervisorId,
                    newSupervisorEmployeeId: $dto->supervisorEmployeeId,
                    validFrom: $dto->validFrom,
                    assignedBy: $dto->assignedBy,
                ));
            } else {
                event(new EmployeeSupervisorAssigned(
                    employeeId: $dto->employeeId,
                    supervisorEmployeeId: $dto->supervisorEmployeeId,
                    validFrom: $dto->validFrom,
                    assignedBy: $dto->assignedBy,
                ));
            }
        }

        return $record;
    }

    private function wouldCreateCycle(int $employeeId, int $proposedSupervisorId): bool
    {
        $rows = DB::select('
            WITH RECURSIVE chain AS (
                SELECT supervisor_employee_id, ARRAY[employee_id] AS visited
                FROM employee_supervisors
                WHERE employee_id = ?
                  AND valid_until IS NULL
                UNION ALL
                SELECT es.supervisor_employee_id, c.visited || es.employee_id
                FROM employee_supervisors es
                INNER JOIN chain c ON es.employee_id = c.supervisor_employee_id
                WHERE es.valid_until IS NULL
                  AND NOT (es.employee_id = ANY(c.visited))
            )
            SELECT 1 AS found FROM chain WHERE supervisor_employee_id = ? LIMIT 1
        ', [$proposedSupervisorId, $employeeId]);

        return $rows !== [];
    }
}
