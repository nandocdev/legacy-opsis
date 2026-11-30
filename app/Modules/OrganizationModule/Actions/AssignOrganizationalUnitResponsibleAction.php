<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Actions;

use App\Modules\OrganizationModule\DTOs\AssignOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\Events\OrganizationalUnitResponsibleAssigned;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitResponsibilityException;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use Illuminate\Support\Facades\DB;

class AssignOrganizationalUnitResponsibleAction
{
    public function __construct(
        private readonly EmployeeDirectoryQueryInterface $employeeDirectory,
    ) {}

    public function execute(AssignOrganizationalUnitResponsibleDTO $dto): OrganizationalUnitResponsibility
    {
        if ($dto->validUntil !== null && $dto->validUntil < $dto->validFrom) {
            throw OrganizationalUnitResponsibilityException::invalidDateRange($dto->validFrom, $dto->validUntil);
        }

        $employee = $this->employeeDirectory->findById($dto->employeeId);
        if ($employee === null) {
            throw OrganizationalUnitResponsibilityException::employeeNotFound($dto->employeeId);
        }

        if (! $employee->isActive) {
            throw OrganizationalUnitResponsibilityException::inactiveEmployee($dto->employeeId);
        }

        $record = DB::transaction(function () use ($dto): OrganizationalUnitResponsibility {
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(?)', [crc32('org_unit_responsibility_'.$dto->unitId)]);
            }

            $unit = OrganizationalUnit::query()->lockForUpdate()->find($dto->unitId);
            if ($unit === null) {
                throw OrganizationalUnitResponsibilityException::unitNotFound($dto->unitId);
            }

            if (! $unit->is_active) {
                throw OrganizationalUnitResponsibilityException::inactiveUnit($dto->unitId);
            }

            if ($dto->validUntil === null) {
                $hasOpen = OrganizationalUnitResponsibility::query()
                    ->where('organizational_unit_id', $dto->unitId)
                    ->whereNull('valid_until')
                    ->exists();

                if ($hasOpen) {
                    throw OrganizationalUnitResponsibilityException::alreadyHasOpenResponsibility($dto->unitId);
                }
            }

            if ($this->hasOverlap($dto->unitId, $dto->validFrom, $dto->validUntil)) {
                throw OrganizationalUnitResponsibilityException::overlappingPeriod($dto->unitId, $dto->validFrom, $dto->validUntil);
            }

            return OrganizationalUnitResponsibility::query()->create([
                'organizational_unit_id' => $dto->unitId,
                'employee_id' => $dto->employeeId,
                'valid_from' => $dto->validFrom,
                'valid_until' => $dto->validUntil,
                'assigned_by' => $dto->assignedBy,
                'reason' => $dto->reason,
            ]);
        });

        event(new OrganizationalUnitResponsibleAssigned(
            unitId: $dto->unitId,
            employeeId: $dto->employeeId,
            validFrom: $dto->validFrom,
            validUntil: $dto->validUntil,
            assignedBy: $dto->assignedBy,
            reason: $dto->reason,
        ));

        return $record;
    }

    private function hasOverlap(int $unitId, string $validFrom, ?string $validUntil): bool
    {
        return OrganizationalUnitResponsibility::query()
            ->where('organizational_unit_id', $unitId)
            ->where(static function ($query) use ($validFrom, $validUntil): void {
                if ($validUntil !== null) {
                    $query->whereDate('valid_from', '<', $validUntil);
                }
                $query->where(static function ($inner) use ($validFrom): void {
                    $inner->whereNull('valid_until')
                        ->orWhereDate('valid_until', '>', $validFrom);
                });
            })
            ->exists();
    }
}
