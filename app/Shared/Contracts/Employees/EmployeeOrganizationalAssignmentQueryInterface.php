<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Employees;

use App\Shared\DTOs\Employees\EmployeeOrganizationalAssignmentDTO;

interface EmployeeOrganizationalAssignmentQueryInterface
{
    public function getCurrentAssignment(int $employeeId): ?EmployeeOrganizationalAssignmentDTO;

    /**
     * @return array<int, EmployeeOrganizationalAssignmentDTO>
     */
    public function getAssignmentHistory(int $employeeId): array;

    /**
     * @return array<int>
     */
    public function getEmployeeIdsByUnit(int $organizationalUnitId, bool $onlyActiveEmployees = true): array;

    /**
     * @param  array<int>  $organizationalUnitIds
     * @return array{active: int, inactive: int, total: int}
     */
    public function countByOrganizationalUnits(array $organizationalUnitIds): array;

    public function hasActiveEmployeesInUnit(int $organizationalUnitId): bool;
}
