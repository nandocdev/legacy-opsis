<?php

declare(strict_types=1);

namespace App\Modules\ReportingModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\ReportingModule\DTOs\ReportFilterDTO;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;

class ReportPolicy
{
    /**
     * Categorías expuestas por el generador de reportes.
     */
    public const array CATEGORIES = ['attendance', 'activities', 'volume', 'performance'];

    /**
     * Subreportes válidos por categoría.
     *
     * @var array<string, list<string>>
     */
    public const array SUB_REPORTS = [
        'attendance' => ['absenteeism', 'tardiness', 'leaves', 'vacations', 'summary'],
        'activities' => ['intraday', 'period'],
        'volume' => ['queue', 'interval', 'summary'],
        'performance' => ['agent', 'team', 'ranking'],
    ];

    public function export(User $user): bool
    {
        return $user->checkPermissionTo('reports.export');
    }

    public function viewAll(User $user): bool
    {
        if ($user->hasRole(['admin', 'wfm', 'director', 'chief', 'coordinator'])) {
            return true;
        }

        return app(OrganizationalScopeQueryInterface::class)
            ->resolveContext((int) $user->id)
            ->allowsAll();
    }

    public function viewTeam(User $user): bool
    {
        if ($user->hasRole('supervisor') && $user->employee?->team_id !== null) {
            return true;
        }

        return app(OrganizationalScopeQueryInterface::class)->getUserScopes((int) $user->id) !== [];
    }

    /**
     * El usuario puede entrar a /reportes si puede ver al menos una categoría.
     */
    public function canAccessReports(User $user): bool
    {
        return $this->viewAll($user)
            || $this->viewTeam($user)
            || collect(self::CATEGORIES)->contains(fn (string $category): bool => $this->canViewCategory($user, $category));
    }

    public function canViewCategory(User $user, string $category): bool
    {
        $permission = match ($category) {
            'attendance' => 'reports.attendance.view',
            'activities' => 'reports.activities.view',
            'volume' => 'reports.volume.view',
            'performance' => 'reports.performance.view',
            default => null,
        };

        return $permission !== null && $user->checkPermissionTo($permission);
    }

    public function canViewSubReport(User $user, string $category, string $subReport): bool
    {
        if (! in_array($subReport, self::SUB_REPORTS[$category] ?? [], true)) {
            return false;
        }

        if (! $this->canViewCategory($user, $category)) {
            return false;
        }

        if ($category !== 'performance') {
            return true;
        }

        return $user->checkPermissionTo("reports.performance.{$subReport}.view");
    }

    /**
     * Equipo al que debe limitarse la consulta.
     *
     * `null` significa acceso global; `0` significa sin acceso.
     */
    public function teamScopeId(User $user): ?int
    {
        if ($this->viewAll($user)) {
            return null;
        }

        if ($this->viewTeam($user)) {
            return (int) ($user->employee?->team_id ?? 0);
        }

        return 0;
    }

    /**
     * Unidades organizacionales accesibles para reportes (`null` = acceso global, `[]` = sin acceso).
     *
     * @return array<int, int>|null
     */
    public function accessibleOrganizationalUnitIds(User $user): ?array
    {
        $context = app(OrganizationalScopeQueryInterface::class)->resolveContext((int) $user->id);

        if ($this->viewAll($user) || $context->allowsAll()) {
            return null;
        }

        return $context->accessibleUnitIds;
    }

    public function canAccessUnit(User $user, int $unitId): bool
    {
        $allowed = $this->accessibleOrganizationalUnitIds($user);

        return $allowed === null || in_array($unitId, $allowed, true);
    }

    public function scopeFilters(User $user, ReportFilterDTO $filters): ReportFilterDTO
    {
        abort_unless($this->canAccessReports($user), 403);

        $accessibleUnitIds = $this->accessibleOrganizationalUnitIds($user);
        if ($accessibleUnitIds === null) {
            return $filters;
        }

        $ownEmployee = Employee::where('user_id', $user->id)->first(['id', 'team_id']);
        if ($ownEmployee !== null) {
            foreach (app(OrganizationalUnitResponsibilityQueryInterface::class)->getUnitsByResponsibleEmployee((int) $ownEmployee->id) as $resp) {
                $accessibleUnitIds[] = (int) $resp->organizationalUnitId;
            }
            $accessibleUnitIds = array_values(array_unique(array_map('intval', $accessibleUnitIds)));
        }

        if ($filters->organizationalUnitId !== null && ! in_array($filters->organizationalUnitId, $accessibleUnitIds, true)) {
            abort(403);
        }

        $allowedEmployeeIds = $ownEmployee !== null
            ? array_values(array_unique(array_merge(
                [(int) $ownEmployee->id],
                app(EmployeeSupervisorQueryInterface::class)->getSubtreeIds((int) $ownEmployee->id)
            )))
            : [];

        $teamScope = $this->teamScopeId($user);
        if ($accessibleUnitIds === [] && $allowedEmployeeIds === [] && ($teamScope === 0 || $teamScope === null)) {
            abort(403);
        }

        return new ReportFilterDTO(
            dateFrom: $filters->dateFrom,
            dateTo: $filters->dateTo,
            format: $filters->format,
            teamId: $filters->teamId ?? ($teamScope > 0 ? $teamScope : null),
            employeeId: $filters->employeeId,
            queueId: $filters->queueId,
            justified: $filters->justified,
            originType: $filters->originType,
            interval: $filters->interval,
            organizationalUnitId: $filters->organizationalUnitId,
            accessibleUnitIds: $accessibleUnitIds,
            allowedEmployeeIds: $allowedEmployeeIds,
        );
    }
}
