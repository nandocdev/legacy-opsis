<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Services;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class QualityAccessService
{
    /**
     * @return string[]
     */
    private const GLOBAL_ROLES = [
        'admin',
        'wfm',
        'director',
        'quality-admin',
        'quality-coordinator',
        'auditor',
    ];

    public function hasGlobalScope(User $user): bool
    {
        return $user->hasAnyRole(self::GLOBAL_ROLES);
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
        $ownTeamId = Employee::where('user_id', $user->id)->value('team_id');

        if ($ownTeamId !== null && $user->hasAnyRole(['coordinator', 'quality-supervisor', 'supervisor'])) {
            $teamIds->push($ownTeamId);
        }

        return Employee::query()->where(function (Builder $query) use ($user, $teamIds): void {
            $query->where('user_id', $user->id);

            if ($teamIds->isNotEmpty()) {
                $query->orWhereIn('team_id', $teamIds);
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

        if ($employee->team_id === null) {
            return false;
        }

        if (Team::whereKey($employee->team_id)->where('supervisor_id', $user->id)->exists()) {
            return true;
        }

        $ownTeamId = Employee::where('user_id', $user->id)->value('team_id');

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
