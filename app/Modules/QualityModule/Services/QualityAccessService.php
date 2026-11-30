<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Services;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Models\Evaluation;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

final class QualityAccessService
{
    public function hasGlobalScope(User $user): bool
    {
        if ($this->hasQualityAccessAll($user)) {
            return true;
        }

        return app(OrganizationalScopeQueryInterface::class)
            ->resolveContext((int) $user->id)
            ->allowsAll();
    }

    private function hasQualityAccessAll(User $user): bool
    {
        try {
            return $user->hasPermissionTo('quality.access.all');
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }

    /**
     * @return Collection<int, int>
     */
    public function teamIdsFor(User $user): Collection
    {
        $teamIds = Team::where('supervisor_id', $user->id)->pluck('id');
        $ownTeamId = Employee::where('user_id', $user->id)->value('team_id');

        if ($ownTeamId !== null) {
            $teamIds->push($ownTeamId);
        }

        return $teamIds->unique()->values();
    }

    /**
     * Empleados que el usuario puede consultar según su alcance organizacional.
     */
    public function employeesVisibleTo(User $user): Builder
    {
        if ($this->hasGlobalScope($user)) {
            return Employee::query();
        }

        $teamIds = Team::where('supervisor_id', $user->id)->pluck('id');
        $ownEmployee = Employee::where('user_id', $user->id)->first(['id', 'team_id']);
        $ownTeamId = $ownEmployee?->team_id;

        if ($ownTeamId !== null && $user->hasAnyRole(['coordinator', 'quality-supervisor', 'supervisor'])) {
            $teamIds->push($ownTeamId);
        }

        $scopedEmployeeIds = [];
        $context = app(OrganizationalScopeQueryInterface::class)->resolveContext((int) $user->id);
        if ($context->accessibleUnitIds !== []) {
            $assignQuery = app(EmployeeOrganizationalAssignmentQueryInterface::class);
            foreach ($context->accessibleUnitIds as $unitId) {
                array_push($scopedEmployeeIds, ...$assignQuery->getEmployeeIdsByUnit((int) $unitId, false));
            }
        }
        if ($ownEmployee !== null) {
            array_push($scopedEmployeeIds, ...app(EmployeeSupervisorQueryInterface::class)->getSubtreeIds((int) $ownEmployee->id));
        }
        $scopedEmployeeIds = array_values(array_unique(array_map('intval', $scopedEmployeeIds)));

        return Employee::query()->where(function (Builder $query) use ($user, $teamIds, $scopedEmployeeIds): void {
            $query->where('user_id', $user->id);

            if ($teamIds->isNotEmpty()) {
                $query->orWhereIn('team_id', $teamIds);
            }

            if ($scopedEmployeeIds !== []) {
                $query->orWhereIn('id', $scopedEmployeeIds);
            }
        });
    }

    public function canAccessEmployee(User $user, ?Employee $employee): bool
    {
        if ($employee === null) {
            return false;
        }

        if ($this->hasGlobalScope($user)) {
            return true;
        }

        if ($employee->user_id !== null && $employee->user_id === $user->id) {
            return true;
        }

        $unitId = $employee->currentOrganizationalAssignment()->value('organizational_unit_id');
        if ($unitId !== null && app(OrganizationalScopeQueryInterface::class)->hasAccessToUnit((int) $user->id, (int) $unitId)) {
            return true;
        }

        $ownEmployee = Employee::where('user_id', $user->id)->first(['id', 'team_id']);
        if ($ownEmployee !== null && in_array((int) $employee->id, app(EmployeeSupervisorQueryInterface::class)->getSubtreeIds((int) $ownEmployee->id), true)) {
            return true;
        }

        if ($employee->team_id === null) {
            return false;
        }

        if (Team::whereKey($employee->team_id)->where('supervisor_id', $user->id)->exists()) {
            return true;
        }

        $ownTeamId = $ownEmployee?->team_id;

        return $ownTeamId !== null
            && $ownTeamId === $employee->team_id
            && $user->hasAnyRole(['coordinator', 'quality-supervisor', 'supervisor']);
    }

    public function canAccessEvaluation(User $user, Evaluation $evaluation): bool
    {
        if ($this->hasGlobalScope($user)) {
            return true;
        }

        if ($evaluation->evaluator_id === $user->id) {
            return true;
        }

        return $this->canAccessEmployee($user, $evaluation->employee);
    }
}
