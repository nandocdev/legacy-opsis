<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Services;

use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\Team;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use App\Shared\DTOs\AccessControl\OrganizationalAccessContextDTO;
use App\Shared\DTOs\Organization\OrganizationalTreeNodeDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;

class OperationsOrganizationalScopeService
{
    public function __construct(
        private readonly OrganizationalScopeQueryInterface $scopeQuery,
        private readonly EmployeeOrganizationalAssignmentQueryInterface $assignmentQuery,
        private readonly EmployeeSupervisorQueryInterface $supervisorQuery,
        private readonly OrganizationalStructureQueryInterface $structureQuery,
        private readonly OrganizationalUnitResponsibilityQueryInterface $responsibilityQuery,
        private readonly OrganizationalUnitLookupInterface $unitLookup,
    ) {}

    public function resolveContext(
        int $userId,
        ?string $globalPermission = null,
        ?string $asOfDate = null,
    ): OrganizationalAccessContextDTO {
        return $this->scopeQuery->resolveContext($userId, $globalPermission, $asOfDate);
    }

    /**
     * @return array<int, OrganizationalUnitDTO>
     */
    public function resolveVisibleUnits(
        int $userId,
        ?int $employeeId = null,
        ?string $globalPermission = null,
        ?string $asOfDate = null,
    ): array {
        $context = $this->scopeQuery->resolveContext($userId, $globalPermission, $asOfDate);
        if (! $context->isActiveUser) {
            return [];
        }

        if ($context->allowsAll()) {
            return $this->flattenTreeUnits($this->structureQuery->getTree(null, true));
        }

        $unitIds = $context->accessibleUnitIds;
        if ($employeeId !== null) {
            foreach ($this->responsibilityQuery->getUnitsByResponsibleEmployee($employeeId, $asOfDate) as $resp) {
                $unitIds[] = $resp->organizationalUnitId;
            }
        }

        $unitIds = array_values(array_unique(array_map('intval', $unitIds)));
        if ($unitIds === []) {
            return [];
        }

        $unitsById = [];
        foreach ($unitIds as $unitId) {
            $unit = $this->unitLookup->findById($unitId);
            if ($unit !== null && $unit->isActive) {
                $unitsById[$unit->id] = $unit;
            }
        }

        return array_values($unitsById);
    }

    /**
     * @return array<int, int>
     */
    public function resolveVisibleUnitIds(
        int $userId,
        ?int $employeeId = null,
        ?string $globalPermission = null,
        ?string $asOfDate = null,
    ): array {
        return array_map(
            static fn (OrganizationalUnitDTO $unit): int => $unit->id,
            $this->resolveVisibleUnits($userId, $employeeId, $globalPermission, $asOfDate)
        );
    }

    /**
     * Resuelve los IDs de empleados visibles. Devuelve `null` solo cuando `allowsAll()` es true.
     *
     * @return array<int, int>|null
     */
    public function resolveVisibleEmployeeIds(
        int $userId,
        ?int $employeeId = null,
        ?string $globalPermission = null,
        ?string $asOfDate = null,
    ): ?array {
        $context = $this->scopeQuery->resolveContext($userId, $globalPermission, $asOfDate);
        if (! $context->isActiveUser) {
            return [];
        }

        if ($context->allowsAll()) {
            return null;
        }

        $ids = [];
        $unitIds = $context->accessibleUnitIds;

        if ($employeeId !== null) {
            $ids[] = $employeeId;
            array_push($ids, ...$this->supervisorQuery->getSubtreeIds($employeeId));

            foreach ($this->responsibilityQuery->getUnitsByResponsibleEmployee($employeeId, $asOfDate) as $resp) {
                $unitIds[] = $resp->organizationalUnitId;
            }
        }

        $unitIds = array_values(array_unique(array_map('intval', $unitIds)));
        if ($unitIds !== []) {
            if ($asOfDate !== null) {
                $historicalIds = EmployeeOrganizationalAssignment::query()
                    ->activeAt($asOfDate)
                    ->whereIn('organizational_unit_id', $unitIds)
                    ->pluck('employee_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                array_push($ids, ...$historicalIds);
            } else {
                foreach ($unitIds as $unitId) {
                    array_push($ids, ...$this->assignmentQuery->getEmployeeIdsByUnit($unitId, false));
                }
            }
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * @return array<int, int>
     */
    public function resolveUnitEmployeeIds(int $unitId, bool $includeDescendants = true, ?string $asOfDate = null): array
    {
        $unitIds = [$unitId];
        if ($includeDescendants) {
            $unitIds = array_values(array_unique(array_merge(
                $unitIds,
                $this->structureQuery->getDescendantIds($unitId, true)
            )));
        }

        if ($asOfDate !== null) {
            return EmployeeOrganizationalAssignment::query()
                ->activeAt($asOfDate)
                ->whereIn('organizational_unit_id', $unitIds)
                ->pluck('employee_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        $employeeIds = [];
        foreach ($unitIds as $targetUnitId) {
            array_push($employeeIds, ...$this->assignmentQuery->getEmployeeIdsByUnit((int) $targetUnitId, false));
        }

        return array_values(array_unique(array_map('intval', $employeeIds)));
    }

    /**
     * @return array<int, int>
     */
    public function resolveOperationalTeamIds(
        int $userId,
        ?int $employeeId = null,
        ?string $globalPermission = null,
    ): array {
        $visibleEmployeeIds = $this->resolveVisibleEmployeeIds($userId, $employeeId, $globalPermission);

        if ($visibleEmployeeIds === null) {
            return Team::active()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        if ($visibleEmployeeIds === []) {
            return [];
        }

        return Team::active()
            ->whereHas('members', fn ($mq) => $mq->where('is_active', true)->whereIn('employee_id', $visibleEmployeeIds))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $nodes
     * @return array<int, OrganizationalUnitDTO>
     */
    private function flattenTreeUnits(array $nodes): array
    {
        $items = [];
        foreach ($nodes as $node) {
            $items[] = $node->unit;
            if ($node->children !== []) {
                array_push($items, ...$this->flattenTreeUnits($node->children));
            }
        }

        return $items;
    }
}
