<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Actions;

use App\Modules\OrganizationModule\DTOs\ChangeOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\Events\OrganizationalUnitResponsibleAssigned;
use App\Modules\OrganizationModule\Events\OrganizationalUnitResponsibleChanged;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitResponsibilityException;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use Illuminate\Support\Facades\DB;

class ChangeOrganizationalUnitResponsibleAction
{
    public function __construct(
        private readonly EmployeeDirectoryQueryInterface $employeeDirectory,
    ) {}

    public function execute(ChangeOrganizationalUnitResponsibleDTO $dto): OrganizationalUnitResponsibility
    {
        $employee = $this->employeeDirectory->findById($dto->newEmployeeId);
        if ($employee === null) {
            throw OrganizationalUnitResponsibilityException::employeeNotFound($dto->newEmployeeId);
        }

        if (! $employee->isActive) {
            throw OrganizationalUnitResponsibilityException::inactiveEmployee($dto->newEmployeeId);
        }

        $previousEmployeeId = null;
        $changed = false;

        $record = DB::transaction(function () use ($dto, &$previousEmployeeId, &$changed): OrganizationalUnitResponsibility {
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

            $current = OrganizationalUnitResponsibility::query()
                ->where('organizational_unit_id', $dto->unitId)
                ->whereNull('valid_until')
                ->lockForUpdate()
                ->first();

            if ($current !== null && (int) $current->employee_id === $dto->newEmployeeId) {
                return $current;
            }

            if ($current !== null) {
                $from = $current->valid_from->toDateString();
                if ($dto->validFrom < $from) {
                    throw OrganizationalUnitResponsibilityException::invalidDateRange($from, $dto->validFrom);
                }

                $previousEmployeeId = (int) $current->employee_id;
                $current->update([
                    'valid_until' => $dto->validFrom,
                ]);
            }

            $hasOverlap = OrganizationalUnitResponsibility::query()
                ->where('organizational_unit_id', $dto->unitId)
                ->when($current !== null, fn ($q) => $q->where('id', '!=', $current->id))
                ->where(static function ($query) use ($dto): void {
                    $query->whereNull('valid_until')
                        ->orWhereDate('valid_until', '>', $dto->validFrom);
                })
                ->exists();

            if ($hasOverlap) {
                throw OrganizationalUnitResponsibilityException::overlappingPeriod($dto->unitId, $dto->validFrom, null);
            }

            $changed = true;

            return OrganizationalUnitResponsibility::query()->create([
                'organizational_unit_id' => $dto->unitId,
                'employee_id' => $dto->newEmployeeId,
                'valid_from' => $dto->validFrom,
                'valid_until' => null,
                'assigned_by' => $dto->assignedBy,
                'reason' => $dto->reason,
            ]);
        });

        if ($changed) {
            if ($previousEmployeeId !== null) {
                event(new OrganizationalUnitResponsibleChanged(
                    unitId: $dto->unitId,
                    previousEmployeeId: $previousEmployeeId,
                    newEmployeeId: $dto->newEmployeeId,
                    validFrom: $dto->validFrom,
                    assignedBy: $dto->assignedBy,
                    reason: $dto->reason,
                ));
            } else {
                event(new OrganizationalUnitResponsibleAssigned(
                    unitId: $dto->unitId,
                    employeeId: $dto->newEmployeeId,
                    validFrom: $dto->validFrom,
                    validUntil: null,
                    assignedBy: $dto->assignedBy,
                    reason: $dto->reason,
                ));
            }
        }

        return $record;
    }
}
