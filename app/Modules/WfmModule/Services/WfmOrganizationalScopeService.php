<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Services;

use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use App\Shared\DTOs\AccessControl\OrganizationalAccessContextDTO;
use App\Shared\DTOs\Organization\OrganizationalTreeNodeDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;

class WfmOrganizationalScopeService
{
    public function __construct(
        private readonly OrganizationalScopeQueryInterface $scopeQuery,
        private readonly EmployeeOrganizationalAssignmentQueryInterface $assignmentQuery,
        private readonly EmployeeSupervisorQueryInterface $supervisorQuery,
        private readonly OrganizationalStructureQueryInterface $structureQuery,
        private readonly OrganizationalUnitResponsibilityQueryInterface $responsibilityQuery,
    ) {}

    public function resolveContext(int $userId, ?string $globalPermission = null): OrganizationalAccessContextDTO
    {
        return $this->scopeQuery->resolveContext($userId, $globalPermission);
    }

    /**
     * Resuelve las unidades organizacionales activas visibles para el usuario
     * combinando scopes organizacionales, responsabilidad vigente y asignación propia.
     *
     * @return array<int, OrganizationalUnitDTO>
     */
    public function resolveVisibleUnits(
        int $userId,
        ?int $employeeId = null,
        ?string $globalPermission = null,
    ): array {
        $context = $this->scopeQuery->resolveContext($userId, $globalPermission);
        if (! $context->isActiveUser) {
            return [];
        }

        $tree = $this->structureQuery->getTree(true);
        $flatUnits = $this->flattenTreeUnits($tree->roots);

        if ($context->allowsAll()) {
            return $flatUnits;
        }

        $allowedIds = $context->accessibleUnitIds;

        if ($employeeId !== null) {
            foreach ($this->responsibilityQuery->getUnitsByResponsibleEmployee($employeeId) as $resp) {
                $allowedIds[] = $resp->organizationalUnitId;
                array_push($allowedIds, ...$this->structureQuery->getDescendantIds($resp->organizationalUnitId, true));
            }

            if ($allowedIds === []) {
                $ownAssignment = $this->assignmentQuery->getCurrentAssignment($employeeId);
                if ($ownAssignment !== null) {
                    $allowedIds[] = $ownAssignment->organizationalUnitId;
                }
            }
        }

        $allowedMap = array_flip(array_values(array_unique(array_map('intval', $allowedIds))));

        return array_values(array_filter(
            $flatUnits,
            static fn (OrganizationalUnitDTO $unit): bool => isset($allowedMap[$unit->id])
        ));
    }

    /**
     * @return array<int, int>
     */
    public function resolveVisibleUnitIds(
        int $userId,
        ?int $employeeId = null,
        ?string $globalPermission = null,
    ): array {
        return array_map(
            static fn (OrganizationalUnitDTO $unit): int => $unit->id,
            $this->resolveVisibleUnits($userId, $employeeId, $globalPermission)
        );
    }

    /**
     * @return array<int, int>
     */
    public function resolveUnitEmployeeIds(int $unitId, bool $includeDescendants = true): array
    {
        return $this->assignmentQuery->getEmployeeIdsByUnit($unitId, $includeDescendants);
    }

    public function resolveDefaultUnitId(
        int $userId,
        ?int $employeeId = null,
        ?string $globalPermission = null,
    ): ?int {
        if ($employeeId !== null) {
            $responsibleUnits = $this->responsibilityQuery->getUnitsByResponsibleEmployee($employeeId);
            if ($responsibleUnits !== []) {
                return $responsibleUnits[0]->organizationalUnitId;
            }

            $ownAssignment = $this->assignmentQuery->getCurrentAssignment($employeeId);
            if ($ownAssignment !== null) {
                return $ownAssignment->organizationalUnitId;
            }
        }

        $visible = $this->resolveVisibleUnitIds($userId, $employeeId, $globalPermission);

        return $visible[0] ?? null;
    }

    /**
     * Resuelve IDs de empleados visibles por ámbito organizacional, responsabilidad de unidad y supervisión.
     *
     * @return array<int, int>
     */
    public function resolveVisibleEmployeeIds(
        int $userId,
        ?int $employeeId = null,
        ?string $globalPermission = null,
    ): array {
        $context = $this->scopeQuery->resolveContext($userId, $globalPermission);
        if (! $context->isActiveUser) {
            return [];
        }

        $ids = [];
        $unitIds = $context->allowsAll()
            ? array_map(static fn (OrganizationalUnitDTO $u): int => $u->id, $this->resolveVisibleUnits($userId, $employeeId, $globalPermission))
            : $context->accessibleUnitIds;

        if ($employeeId !== null) {
            $ids[] = $employeeId;
            array_push($ids, ...$this->supervisorQuery->getSubtreeIds($employeeId));

            foreach ($this->responsibilityQuery->getUnitsByResponsibleEmployee($employeeId) as $resp) {
                $unitIds[] = $resp->organizationalUnitId;
            }
        }

        foreach (array_values(array_unique(array_map('intval', $unitIds))) as $unitId) {
            array_push($ids, ...$this->assignmentQuery->getEmployeeIdsByUnit($unitId, true));
        }

        return array_values(array_unique(array_map('intval', $ids)));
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
