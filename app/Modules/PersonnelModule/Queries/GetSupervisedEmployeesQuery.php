<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Queries;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use App\Modules\PersonnelModule\Support\PersonnelMapper;
use App\Shared\DTOs\Employees\EmployeeSummaryDTO;

class GetSupervisedEmployeesQuery
{
    /**
     * @return array<int, EmployeeSummaryDTO>
     */
    public function execute(int $supervisorEmployeeId): array
    {
        $employeeIds = EmployeeSupervisor::query()
            ->where('supervisor_employee_id', $supervisorEmployeeId)
            ->current()
            ->pluck('employee_id')
            ->all();

        if ($employeeIds === []) {
            return [];
        }

        return Employee::query()
            ->with('currentOrganizationalAssignment')
            ->whereIn('id', $employeeIds)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->map(static fn (Employee $e): EmployeeSummaryDTO => PersonnelMapper::toSummaryDTO($e))
            ->all();
    }
}
