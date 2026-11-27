<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Queries;

use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Support\PersonnelMapper;
use App\Shared\DTOs\Employees\EmployeeOrganizationalAssignmentDTO;

class GetEmployeeOrganizationalHistoryQuery
{
    /**
     * @return array<int, EmployeeOrganizationalAssignmentDTO>
     */
    public function execute(int $employeeId): array
    {
        return EmployeeOrganizationalAssignment::query()
            ->where('employee_id', $employeeId)
            ->orderByDesc('valid_from')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (EmployeeOrganizationalAssignment $row): EmployeeOrganizationalAssignmentDTO => PersonnelMapper::toAssignmentDTO($row))
            ->all();
    }
}
