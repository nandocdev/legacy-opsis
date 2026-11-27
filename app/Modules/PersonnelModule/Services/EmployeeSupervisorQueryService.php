<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Services;

use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use App\Modules\PersonnelModule\Queries\GetEmployeeSupervisorQuery;
use App\Modules\PersonnelModule\Queries\GetSupervisionTreeQuery;
use App\Modules\PersonnelModule\Support\PersonnelMapper;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use App\Shared\DTOs\Employees\EmployeeSupervisorDTO;

class EmployeeSupervisorQueryService implements EmployeeSupervisorQueryInterface
{
    public function __construct(
        private readonly GetEmployeeSupervisorQuery $supervisorQuery,
        private readonly GetSupervisionTreeQuery $treeQuery,
    ) {}

    public function getCurrentSupervisor(int $employeeId): ?EmployeeSupervisorDTO
    {
        return $this->supervisorQuery->execute($employeeId);
    }

    /**
     * @return array<int>
     */
    public function getSubordinateIds(int $supervisorEmployeeId): array
    {
        return EmployeeSupervisor::query()
            ->where('supervisor_employee_id', $supervisorEmployeeId)
            ->current()
            ->pluck('employee_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @return array<int>
     */
    public function getSubtreeIds(int $supervisorEmployeeId): array
    {
        return $this->treeQuery->execute($supervisorEmployeeId);
    }

    /**
     * @return array<int, EmployeeSupervisorDTO>
     */
    public function getSupervisorHistory(int $employeeId): array
    {
        return EmployeeSupervisor::query()
            ->with('supervisor')
            ->where('employee_id', $employeeId)
            ->orderByDesc('valid_from')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (EmployeeSupervisor $row): EmployeeSupervisorDTO => PersonnelMapper::toSupervisorDTO($row))
            ->all();
    }
}
