<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Queries;

use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Support\PersonnelMapper;
use App\Shared\DTOs\Employees\EmployeeOrganizationalAssignmentDTO;

class GetEmployeeOrganizationalAssignmentQuery
{
    public function execute(int $employeeId): ?EmployeeOrganizationalAssignmentDTO
    {
        $assignment = EmployeeOrganizationalAssignment::query()
            ->where('employee_id', $employeeId)
            ->current()
            ->first();

        return $assignment !== null ? PersonnelMapper::toAssignmentDTO($assignment) : null;
    }
}
