<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Queries;

use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use App\Modules\PersonnelModule\Support\PersonnelMapper;
use App\Shared\DTOs\Employees\EmployeeSupervisorDTO;

class GetEmployeeSupervisorQuery
{
    public function execute(int $employeeId): ?EmployeeSupervisorDTO
    {
        $supervisor = EmployeeSupervisor::query()
            ->with('supervisor')
            ->where('employee_id', $employeeId)
            ->current()
            ->first();

        return $supervisor !== null ? PersonnelMapper::toSupervisorDTO($supervisor) : null;
    }
}
