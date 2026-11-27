<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use Illuminate\Support\Facades\DB;

class EndEmployeeOrganizationalAssignmentAction
{
    public function execute(int $employeeId, string $validUntil): ?EmployeeOrganizationalAssignment
    {
        return DB::transaction(function () use ($employeeId, $validUntil): ?EmployeeOrganizationalAssignment {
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
    }
}
