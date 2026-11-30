<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Employees;

use App\Shared\DTOs\Employees\EmployeeSupervisorDTO;

interface EmployeeSupervisorQueryInterface
{
    public function getCurrentSupervisor(int $employeeId): ?EmployeeSupervisorDTO;

    /**
     * @return array<int>
     */
    public function getSubordinateIds(int $supervisorEmployeeId): array;

    /**
     * @return array<int>
     */
    public function getSubtreeIds(int $supervisorEmployeeId): array;

    /**
     * @return array<int, EmployeeSupervisorDTO>
     */
    public function getSupervisorHistory(int $employeeId): array;
}
