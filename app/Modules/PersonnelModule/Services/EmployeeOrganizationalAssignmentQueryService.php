<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Services;

use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Queries\GetEmployeeOrganizationalAssignmentQuery;
use App\Modules\PersonnelModule\Queries\GetEmployeeOrganizationalHistoryQuery;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\DTOs\Employees\EmployeeOrganizationalAssignmentDTO;
use Illuminate\Support\Facades\DB;

class EmployeeOrganizationalAssignmentQueryService implements EmployeeOrganizationalAssignmentQueryInterface
{
    public function __construct(
        private readonly GetEmployeeOrganizationalAssignmentQuery $currentQuery,
        private readonly GetEmployeeOrganizationalHistoryQuery $historyQuery,
    ) {}

    public function getCurrentAssignment(int $employeeId): ?EmployeeOrganizationalAssignmentDTO
    {
        return $this->currentQuery->execute($employeeId);
    }

    /**
     * @return array<int, EmployeeOrganizationalAssignmentDTO>
     */
    public function getAssignmentHistory(int $employeeId): array
    {
        return $this->historyQuery->execute($employeeId);
    }

    /**
     * @return array<int>
     */
    public function getEmployeeIdsByUnit(int $organizationalUnitId, bool $onlyActiveEmployees = true): array
    {
        return EmployeeOrganizationalAssignment::query()
            ->join('employees', 'employees.id', '=', 'employee_organizational_assignments.employee_id')
            ->where('employee_organizational_assignments.organizational_unit_id', $organizationalUnitId)
            ->whereNull('employee_organizational_assignments.valid_until')
            ->whereNull('employees.deleted_at')
            ->when($onlyActiveEmployees, static fn ($q) => $q->where('employees.is_active', true))
            ->pluck('employee_organizational_assignments.employee_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @param  array<int>  $organizationalUnitIds
     * @return array{active: int, inactive: int, total: int}
     */
    public function countByOrganizationalUnits(array $organizationalUnitIds): array
    {
        if ($organizationalUnitIds === []) {
            return ['active' => 0, 'inactive' => 0, 'total' => 0];
        }

        $row = DB::table('employee_organizational_assignments as eoa')
            ->join('employees as e', 'e.id', '=', 'eoa.employee_id')
            ->whereIn('eoa.organizational_unit_id', $organizationalUnitIds)
            ->whereNull('eoa.valid_until')
            ->whereNull('e.deleted_at')
            ->selectRaw('COUNT(*) FILTER (WHERE e.is_active = true) AS active_count')
            ->selectRaw('COUNT(*) FILTER (WHERE e.is_active = false) AS inactive_count')
            ->selectRaw('COUNT(*) AS total_count')
            ->first();

        return [
            'active' => (int) ($row->active_count ?? 0),
            'inactive' => (int) ($row->inactive_count ?? 0),
            'total' => (int) ($row->total_count ?? 0),
        ];
    }

    public function hasActiveEmployeesInUnit(int $organizationalUnitId): bool
    {
        return DB::table('employee_organizational_assignments as eoa')
            ->join('employees as e', 'e.id', '=', 'eoa.employee_id')
            ->where('eoa.organizational_unit_id', $organizationalUnitId)
            ->whereNull('eoa.valid_until')
            ->whereNull('e.deleted_at')
            ->where('e.is_active', true)
            ->exists();
    }
}
