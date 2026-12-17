<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Events\EmployeeOrganizationalUnitAssigned;
use App\Modules\PersonnelModule\Events\EmployeeTransferred;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use Illuminate\Support\Facades\DB;

class TransferEmployeeAction
{
    public function __construct(
        private readonly OrganizationalUnitLookupInterface $unitLookup,
    ) {}

    public function execute(AssignEmployeeToOrganizationalUnitDTO $dto): EmployeeOrganizationalAssignment
    {
        $unit = $this->unitLookup->findById($dto->organizationalUnitId);
        if ($unit === null) {
            throw PersonnelDomainException::organizationalUnitNotFound($dto->organizationalUnitId);
        }

        if (! $unit->isActive) {
            throw PersonnelDomainException::inactiveOrganizationalUnit($dto->organizationalUnitId);
        }

        $previousUnitId = null;
        $changed = false;

        $assignment = DB::transaction(function () use ($dto, &$previousUnitId, &$changed): EmployeeOrganizationalAssignment {
            Employee::query()->lockForUpdate()->findOrFail($dto->employeeId);

            app(CheckNepotismAction::class)->execute($dto->employeeId, $dto->organizationalUnitId);

            $current = EmployeeOrganizationalAssignment::query()
                ->where('employee_id', $dto->employeeId)
                ->whereNull('valid_until')
                ->lockForUpdate()
                ->first();

            if ($current !== null && (int) $current->organizational_unit_id === $dto->organizationalUnitId) {
                return $current;
            }

            if ($current !== null) {
                $from = $current->valid_from->toDateString();
                if ($dto->validFrom < $from) {
                    throw PersonnelDomainException::invalidDateRange($from, $dto->validFrom);
                }

                $previousUnitId = (int) $current->organizational_unit_id;
                $current->update(['valid_until' => $dto->validFrom]);
            }

            $changed = true;

            return EmployeeOrganizationalAssignment::query()->create([
                'employee_id' => $dto->employeeId,
                'organizational_unit_id' => $dto->organizationalUnitId,
                'valid_from' => $dto->validFrom,
                'valid_until' => null,
                'assigned_by' => $dto->assignedBy,
                'reason' => $dto->reason,
            ]);
        });

        if ($changed) {
            if ($previousUnitId !== null) {
                event(new EmployeeTransferred(
                    employeeId: $dto->employeeId,
                    previousOrganizationalUnitId: $previousUnitId,
                    newOrganizationalUnitId: $dto->organizationalUnitId,
                    validFrom: $dto->validFrom,
                    assignedBy: $dto->assignedBy,
                    reason: $dto->reason,
                ));
            } else {
                event(new EmployeeOrganizationalUnitAssigned(
                    employeeId: $dto->employeeId,
                    organizationalUnitId: $dto->organizationalUnitId,
                    validFrom: $dto->validFrom,
                    assignedBy: $dto->assignedBy,
                ));
            }
        }

        return $assignment;
    }
}
