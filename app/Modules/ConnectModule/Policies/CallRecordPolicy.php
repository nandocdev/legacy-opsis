<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Policies;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

class CallRecordPolicy
{
    public function before(User $user): ?bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'call_records.viewAny')
            || $this->hasPermission($user, 'call_records.update');
    }

    public function create(User $user): bool
    {
        return $this->hasPermission($user, 'call_records.create')
            || $this->hasPermission($user, 'call_records.update');
    }

    public function view(User $user, CallRecord $callRecord): bool
    {
        return $this->viewAny($user)
            || $user->employee?->id === $callRecord->employee_id;
    }

    public function update(User $user, CallRecord $callRecord): bool
    {
        if (! $this->hasPermission($user, 'call_records.update')) {
            return false;
        }

        if ($callRecord->employee_id === null) {
            return true;
        }

        if ($user->employee?->id === $callRecord->employee_id) {
            return true;
        }

        $unitId = app(EmployeeOrganizationalAssignmentQueryInterface::class)
            ->getCurrentAssignment((int) $callRecord->employee_id)
            ?->organizationalUnitId;

        return $unitId !== null
            && app(OrganizationalScopeQueryInterface::class)->hasAccessToUnit((int) $user->id, (int) $unitId);
    }

    private function hasPermission(User $user, string $permissionName): bool
    {
        try {
            return $user->hasPermissionTo($permissionName);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }
}
