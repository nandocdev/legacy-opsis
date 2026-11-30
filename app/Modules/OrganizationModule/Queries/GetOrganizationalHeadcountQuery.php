<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Queries;

use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\DTOs\Organization\OrganizationalHeadcountDTO;

class GetOrganizationalHeadcountQuery
{
    public function __construct(
        private readonly EmployeeOrganizationalAssignmentQueryInterface $assignmentQuery,
        private readonly OrganizationalStructureQueryInterface $structureQuery,
    ) {}

    public function execute(int $unitId): OrganizationalHeadcountDTO
    {
        $direct = $this->assignmentQuery->countByOrganizationalUnits([$unitId]);
        $descendantIds = $this->structureQuery->getDescendantIds($unitId);
        $subtreeUnitIds = array_values(array_unique(array_merge([$unitId], $descendantIds)));
        $subtree = $this->assignmentQuery->countByOrganizationalUnits($subtreeUnitIds);

        return new OrganizationalHeadcountDTO(
            unitId: $unitId,
            directCount: $direct['active'],
            subtreeCount: $subtree['active'],
            available: true,
            reason: null,
        );
    }
}
