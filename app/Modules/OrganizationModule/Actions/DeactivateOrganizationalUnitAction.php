<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Actions;

use App\Modules\OrganizationModule\Events\OrganizationalUnitDeactivated;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use Illuminate\Support\Facades\DB;

class DeactivateOrganizationalUnitAction
{
    public function __construct(
        private readonly EmployeeOrganizationalAssignmentQueryInterface $assignmentQuery,
    ) {}

    public function execute(int $unitId): OrganizationalUnit
    {
        $deactivated = false;

        $unit = DB::transaction(function () use ($unitId, &$deactivated): OrganizationalUnit {
            $unit = OrganizationalUnit::query()->lockForUpdate()->findOrFail($unitId);

            $hasActiveChildren = OrganizationalUnit::query()
                ->where('parent_id', $unit->id)
                ->where('is_active', true)
                ->exists();

            if ($hasActiveChildren) {
                throw OrganizationalUnitHierarchyException::hasActiveChildren((int) $unit->id);
            }

            if ($this->assignmentQuery->hasActiveEmployeesInUnit((int) $unit->id)) {
                throw OrganizationalUnitHierarchyException::hasActiveEmployees((int) $unit->id);
            }

            if (! $unit->is_active) {
                return $unit;
            }

            $unit->is_active = false;
            $unit->save();
            $deactivated = true;

            return $unit;
        });

        if ($deactivated) {
            event(new OrganizationalUnitDeactivated(
                unitId: (int) $unit->id,
                code: (string) $unit->code,
            ));
        }

        return $unit;
    }
}
