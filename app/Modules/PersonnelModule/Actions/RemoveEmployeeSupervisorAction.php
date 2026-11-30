<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\Events\EmployeeSupervisorRemoved;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use Illuminate\Support\Facades\DB;

class RemoveEmployeeSupervisorAction
{
    public function execute(int $employeeId, string $validUntil, ?int $assignedBy = null): ?EmployeeSupervisor
    {
        $previousSupervisorId = null;

        $removed = DB::transaction(function () use ($employeeId, $validUntil, &$previousSupervisorId): ?EmployeeSupervisor {
            $current = EmployeeSupervisor::query()
                ->where('employee_id', $employeeId)
                ->whereNull('valid_until')
                ->lockForUpdate()
                ->first();

            if ($current === null) {
                return null;
            }

            $from = $current->valid_from->toDateString();
            if ($validUntil < $from) {
                throw PersonnelDomainException::invalidDateRange($from, $validUntil);
            }

            $previousSupervisorId = (int) $current->supervisor_employee_id;
            $current->update(['valid_until' => $validUntil]);

            return $current;
        });

        if ($removed !== null && $previousSupervisorId !== null) {
            event(new EmployeeSupervisorRemoved(
                employeeId: $employeeId,
                previousSupervisorEmployeeId: $previousSupervisorId,
                validUntil: $validUntil,
                assignedBy: $assignedBy,
            ));
        }

        return $removed;
    }
}
