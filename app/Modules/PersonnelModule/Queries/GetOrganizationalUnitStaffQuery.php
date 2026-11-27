<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Queries;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Support\PersonnelMapper;
use App\Shared\DTOs\Employees\EmployeeSummaryDTO;

class GetOrganizationalUnitStaffQuery
{
    /**
     * @return array<int, EmployeeSummaryDTO>
     */
    public function execute(int $organizationalUnitId, bool $onlyActive = true): array
    {
        return Employee::query()
            ->with('currentOrganizationalAssignment')
            ->whereHas('currentOrganizationalAssignment', static fn ($q) => $q->where('organizational_unit_id', $organizationalUnitId))
            ->when($onlyActive, static fn ($q) => $q->where('is_active', true))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->map(static fn (Employee $e): EmployeeSummaryDTO => PersonnelMapper::toSummaryDTO($e, $organizationalUnitId))
            ->all();
    }
}
