<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Services;

use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use App\Shared\DTOs\AccessControl\OrganizationalAccessContextDTO;

class WfmOrganizationalScopeService
{
    public function __construct(
        private readonly OrganizationalScopeQueryInterface $scopeQuery,
        private readonly EmployeeOrganizationalAssignmentQueryInterface $assignmentQuery,
        private readonly EmployeeSupervisorQueryInterface $supervisorQuery,
    ) {}

    public function resolveContext(int $userId, ?string $globalPermission = null): OrganizationalAccessContextDTO
    {
        return $this->scopeQuery->resolveContext($userId, $globalPermission);
    }

    /**
     * Resuelve IDs de empleados visibles por ámbito organizacional y supervisión.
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

        if ($employeeId !== null) {
            $ids[] = $employeeId;
            array_push($ids, ...$this->supervisorQuery->getSubtreeIds($employeeId));
        }

        foreach ($context->accessibleUnitIds as $unitId) {
            array_push($ids, ...$this->assignmentQuery->getEmployeeIdsByUnit($unitId, true));
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }
}
