<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Support;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use App\Shared\DTOs\Employees\EmployeeOrganizationalAssignmentDTO;
use App\Shared\DTOs\Employees\EmployeeSummaryDTO;
use App\Shared\DTOs\Employees\EmployeeSupervisorDTO;

class PersonnelMapper
{
    public static function toSummaryDTO(Employee $employee, ?int $organizationalUnitId = null): EmployeeSummaryDTO
    {
        $unitId = $organizationalUnitId ?? $employee->currentOrganizationalAssignment?->organizational_unit_id;

        return new EmployeeSummaryDTO(
            id: (int) $employee->id,
            userId: $employee->user_id !== null ? (int) $employee->user_id : null,
            employeeNumber: (string) $employee->employee_number,
            username: (string) $employee->username,
            firstName: (string) $employee->first_name,
            lastName: (string) $employee->last_name,
            fullName: trim($employee->first_name.' '.$employee->last_name),
            email: (string) $employee->email,
            organizationalUnitId: $unitId !== null ? (int) $unitId : null,
            positionId: $employee->position_id !== null ? (int) $employee->position_id : null,
            teamId: $employee->team_id !== null ? (int) $employee->team_id : null,
            isActive: (bool) $employee->is_active,
        );
    }

    public static function toAssignmentDTO(EmployeeOrganizationalAssignment $assignment): EmployeeOrganizationalAssignmentDTO
    {
        return new EmployeeOrganizationalAssignmentDTO(
            id: (int) $assignment->id,
            employeeId: (int) $assignment->employee_id,
            organizationalUnitId: (int) $assignment->organizational_unit_id,
            validFrom: $assignment->valid_from->toDateString(),
            validUntil: $assignment->valid_until?->toDateString(),
            assignedBy: $assignment->assigned_by !== null ? (int) $assignment->assigned_by : null,
            reason: $assignment->reason,
        );
    }

    public static function toSupervisorDTO(EmployeeSupervisor $supervisor): EmployeeSupervisorDTO
    {
        $supName = $supervisor->supervisor
            ? trim($supervisor->supervisor->first_name.' '.$supervisor->supervisor->last_name)
            : '';

        return new EmployeeSupervisorDTO(
            id: (int) $supervisor->id,
            employeeId: (int) $supervisor->employee_id,
            supervisorEmployeeId: (int) $supervisor->supervisor_employee_id,
            supervisorName: $supName,
            validFrom: $supervisor->valid_from->toDateString(),
            validUntil: $supervisor->valid_until?->toDateString(),
            assignedBy: $supervisor->assigned_by !== null ? (int) $supervisor->assigned_by : null,
        );
    }
}
