<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Services;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Queries\GetOrganizationalUnitStaffQuery;
use App\Modules\PersonnelModule\Support\PersonnelMapper;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use App\Shared\DTOs\Employees\EmployeeSummaryDTO;

class EmployeeDirectoryQueryService implements EmployeeDirectoryQueryInterface
{
    public function __construct(
        private readonly GetOrganizationalUnitStaffQuery $unitStaffQuery,
        private readonly ?OrganizationalScopeQueryInterface $scopeQuery = null,
    ) {}

    /**
     * @return array<int, EmployeeSummaryDTO>
     */
    public function search(?string $term = null, ?int $organizationalUnitId = null, ?bool $isActive = null): array
    {
        return Employee::query()
            ->with('currentOrganizationalAssignment')
            ->when($term !== null && trim($term) !== '', static function ($q) use ($term): void {
                $needle = '%'.trim($term).'%';
                $q->where(static function ($sub) use ($needle): void {
                    $sub->where('first_name', 'ilike', $needle)
                        ->orWhere('last_name', 'ilike', $needle)
                        ->orWhere('employee_number', 'ilike', $needle)
                        ->orWhere('username', 'ilike', $needle)
                        ->orWhere('email', 'ilike', $needle);
                });
            })
            ->when($organizationalUnitId !== null, static function ($q) use ($organizationalUnitId): void {
                $q->whereHas('currentOrganizationalAssignment', static fn ($sub) => $sub->where('organizational_unit_id', $organizationalUnitId));
            })
            ->when($isActive !== null, static fn ($q) => $q->where('is_active', $isActive))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->map(static fn (Employee $e): EmployeeSummaryDTO => PersonnelMapper::toSummaryDTO($e))
            ->all();
    }

    public function findById(int $employeeId): ?EmployeeSummaryDTO
    {
        $employee = Employee::query()
            ->with('currentOrganizationalAssignment')
            ->find($employeeId);

        return $employee !== null ? PersonnelMapper::toSummaryDTO($employee) : null;
    }

    /**
     * @return array<int, EmployeeSummaryDTO>
     */
    public function getActiveByOrganizationalUnit(int $organizationalUnitId): array
    {
        return $this->unitStaffQuery->execute($organizationalUnitId, true);
    }

    /**
     * @return array<int, EmployeeSummaryDTO>
     */
    public function searchScoped(int $userId, ?string $term = null, ?int $organizationalUnitId = null, ?bool $isActive = null): array
    {
        $scopeQuery = $this->scopeQuery ?? app(OrganizationalScopeQueryInterface::class);
        $context = $scopeQuery->resolveContext($userId, 'employees.view.all');

        if (! $context->isActiveUser) {
            return [];
        }

        if ($organizationalUnitId !== null && ! $context->allowsUnit($organizationalUnitId)) {
            return [];
        }

        if (! $context->allowsAll() && $context->accessibleUnitIds === []) {
            return [];
        }

        return Employee::query()
            ->with('currentOrganizationalAssignment')
            ->when($term !== null && trim($term) !== '', static function ($q) use ($term): void {
                $needle = '%'.trim($term).'%';
                $q->where(static function ($sub) use ($needle): void {
                    $sub->where('first_name', 'ilike', $needle)
                        ->orWhere('last_name', 'ilike', $needle)
                        ->orWhere('employee_number', 'ilike', $needle)
                        ->orWhere('username', 'ilike', $needle)
                        ->orWhere('email', 'ilike', $needle);
                });
            })
            ->when($organizationalUnitId !== null, static function ($q) use ($organizationalUnitId): void {
                $q->whereHas('currentOrganizationalAssignment', static fn ($sub) => $sub->where('organizational_unit_id', $organizationalUnitId));
            })
            ->when(! $context->allowsAll(), static function ($q) use ($context): void {
                $q->whereHas('currentOrganizationalAssignment', static fn ($sub) => $sub->whereIn('organizational_unit_id', $context->accessibleUnitIds));
            })
            ->when($isActive !== null, static fn ($q) => $q->where('is_active', $isActive))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->map(static fn (Employee $e): EmployeeSummaryDTO => PersonnelMapper::toSummaryDTO($e))
            ->all();
    }

    public function findScoped(int $userId, int $employeeId): ?EmployeeSummaryDTO
    {
        $scopeQuery = $this->scopeQuery ?? app(OrganizationalScopeQueryInterface::class);
        $context = $scopeQuery->resolveContext($userId, 'employees.view.all');

        if (! $context->isActiveUser) {
            return null;
        }

        if (! $context->allowsAll() && $context->accessibleUnitIds === []) {
            return null;
        }

        $employee = Employee::query()
            ->with('currentOrganizationalAssignment')
            ->when(! $context->allowsAll(), static function ($q) use ($context): void {
                $q->whereHas('currentOrganizationalAssignment', static fn ($sub) => $sub->whereIn('organizational_unit_id', $context->accessibleUnitIds));
            })
            ->find($employeeId);

        return $employee !== null ? PersonnelMapper::toSummaryDTO($employee) : null;
    }
}
