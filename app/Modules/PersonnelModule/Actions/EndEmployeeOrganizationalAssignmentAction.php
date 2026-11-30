<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\Events\EmployeeOrganizationalAssignmentEnded;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use Illuminate\Support\Facades\DB;

class EndEmployeeOrganizationalAssignmentAction
{
    public function execute(int $employeeId, string $validUntil): ?EmployeeOrganizationalAssignment
    {
        $closed = DB::transaction(function () use ($employeeId, $validUntil): ?EmployeeOrganizationalAssignment {
            $current = EmployeeOrganizationalAssignment::query()
                ->where('employee_id', $employeeId)
                ->whereNull('valid_until')
                ->lockForUpdate()
                ->first();

            if ($current === null) {
                return null;
            }

            $from = $current->valid_from->toDateString();
            if ($validUntil < $from) {
                throw PersonnelDomainException::invalidDateRange($from, $validUntil);
            }

            $current->update(['valid_until' => $validUntil]);

            return $current;
        });

        if ($closed !== null) {
            event(new EmployeeOrganizationalAssignmentEnded(
                employeeId: $employeeId,
                organizationalUnitId: (int) $closed->organizational_unit_id,
                validUntil: $validUntil,
            ));
        }

        return $closed;
    }
}
