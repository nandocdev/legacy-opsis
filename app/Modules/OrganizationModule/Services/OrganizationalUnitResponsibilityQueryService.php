<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Services;

use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use App\Shared\DTOs\Employees\EmployeeSummaryDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitResponsibleDTO;

class OrganizationalUnitResponsibilityQueryService implements OrganizationalUnitResponsibilityQueryInterface
{
    public function __construct(
        private readonly EmployeeDirectoryQueryInterface $employeeDirectory,
    ) {}

    public function getCurrentResponsible(int $unitId, ?string $asOfDate = null): ?OrganizationalUnitResponsibleDTO
    {
        $targetDate = $asOfDate ?? now()->toDateString();

        $record = OrganizationalUnitResponsibility::query()
            ->with('organizationalUnit')
            ->whereHas('organizationalUnit', fn ($q) => $q->where('is_active', true))
            ->forUnit($unitId)
            ->activeAt($targetDate)
            ->orderByDesc('valid_from')
            ->first();

        if ($record === null || $record->organizationalUnit === null) {
            return null;
        }

        $employee = $this->employeeDirectory->findById((int) $record->employee_id);

        return $this->toDTO($record, $record->organizationalUnit, $employee, $targetDate);
    }

    public function getResponsibilityHistory(int $unitId): array
    {
        $targetDate = now()->toDateString();

        $records = OrganizationalUnitResponsibility::query()
            ->with('organizationalUnit')
            ->forUnit($unitId)
            ->orderByDesc('valid_from')
            ->orderByDesc('id')
            ->get();

        if ($records->isEmpty()) {
            return [];
        }

        $employees = $this->indexEmployees();

        return $records
            ->filter(fn (OrganizationalUnitResponsibility $r): bool => $r->organizationalUnit !== null)
            ->map(fn (OrganizationalUnitResponsibility $r): OrganizationalUnitResponsibleDTO => $this->toDTO(
                $r,
                $r->organizationalUnit,
                $employees[(int) $r->employee_id] ?? null,
                $targetDate,
            ))
            ->values()
            ->all();
    }

    public function getUnitsByResponsibleEmployee(int $employeeId, ?string $asOfDate = null, bool $onlyCurrent = true): array
    {
        $targetDate = $asOfDate ?? now()->toDateString();

        $records = OrganizationalUnitResponsibility::query()
            ->with('organizationalUnit')
            ->when($onlyCurrent, fn ($q) => $q->whereHas('organizationalUnit', fn ($u) => $u->where('is_active', true)))
            ->forEmployee($employeeId)
            ->when($onlyCurrent, fn ($q) => $q->activeAt($targetDate))
            ->orderByDesc('valid_from')
            ->get();

        if ($records->isEmpty()) {
            return [];
        }

        $employee = $this->employeeDirectory->findById($employeeId);

        return $records
            ->filter(fn (OrganizationalUnitResponsibility $r): bool => $r->organizationalUnit !== null)
            ->map(fn (OrganizationalUnitResponsibility $r): OrganizationalUnitResponsibleDTO => $this->toDTO(
                $r,
                $r->organizationalUnit,
                $employee,
                $targetDate,
            ))
            ->values()
            ->all();
    }

    public function getCurrentResponsiblesForUnits(array $unitIds, ?string $asOfDate = null): array
    {
        if ($unitIds === []) {
            return [];
        }

        $targetDate = $asOfDate ?? now()->toDateString();

        $records = OrganizationalUnitResponsibility::query()
            ->with('organizationalUnit')
            ->whereHas('organizationalUnit', fn ($q) => $q->where('is_active', true))
            ->whereIn('organizational_unit_id', array_values(array_unique($unitIds)))
            ->activeAt($targetDate)
            ->get();

        if ($records->isEmpty()) {
            return [];
        }

        $employees = $this->indexEmployees();
        $result = [];

        foreach ($records as $record) {
            if ($record->organizationalUnit === null) {
                continue;
            }

            $result[(int) $record->organizational_unit_id] = $this->toDTO(
                $record,
                $record->organizationalUnit,
                $employees[(int) $record->employee_id] ?? null,
                $targetDate,
            );
        }

        return $result;
    }

    public function getUnitsWithoutResponsible(?string $asOfDate = null, bool $onlyActiveUnits = true): array
    {
        $targetDate = $asOfDate ?? now()->toDateString();

        return OrganizationalUnit::query()
            ->when($onlyActiveUnits, fn ($q) => $q->active())
            ->whereDoesntHave('responsibilities', fn ($q) => $q->activeAt($targetDate))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (OrganizationalUnit $unit): OrganizationalUnitDTO => new OrganizationalUnitDTO(
                id: (int) $unit->id,
                parentId: $unit->parent_id !== null ? (int) $unit->parent_id : null,
                code: (string) $unit->code,
                name: (string) $unit->name,
                acronym: $unit->acronym,
                type: $unit->type->value,
                typeLabel: $unit->type->label(),
                description: $unit->description,
                sortOrder: (int) $unit->sort_order,
                isActive: (bool) $unit->is_active,
                metadata: $unit->metadata,
            ))
            ->all();
    }

    /**
     * @return array<int, EmployeeSummaryDTO>
     */
    private function indexEmployees(): array
    {
        $indexed = [];
        foreach ($this->employeeDirectory->search() as $employee) {
            $indexed[$employee->id] = $employee;
        }

        return $indexed;
    }

    private function toDTO(
        OrganizationalUnitResponsibility $record,
        OrganizationalUnit $unit,
        ?EmployeeSummaryDTO $employee,
        string $targetDate,
    ): OrganizationalUnitResponsibleDTO {
        $status = $record->statusAt($targetDate);

        return new OrganizationalUnitResponsibleDTO(
            id: (int) $record->id,
            organizationalUnitId: (int) $record->organizational_unit_id,
            unitCode: (string) $unit->code,
            unitName: (string) $unit->name,
            employeeId: (int) $record->employee_id,
            userId: $employee?->userId,
            employeeNumber: $employee?->employeeNumber ?? '',
            employeeFullName: $employee?->fullName ?? "Empleado #{$record->employee_id}",
            employeeEmail: $employee?->email ?? '',
            employeeIsActive: $employee?->isActive ?? false,
            validFrom: $record->valid_from->toDateString(),
            validUntil: $record->valid_until?->toDateString(),
            assignedBy: $record->assigned_by !== null ? (int) $record->assigned_by : null,
            reason: $record->reason,
            isCurrent: $status === 'current',
            status: $status,
        );
    }
}
