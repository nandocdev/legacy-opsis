<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Organization;

use App\Shared\DTOs\Organization\OrganizationalTreeDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;

interface OrganizationalStructureQueryInterface
{
    public function getTree(bool $onlyActive = false): OrganizationalTreeDTO;

    public function getUnit(int $unitId): ?OrganizationalUnitDTO;

    /**
     * @return list<OrganizationalUnitDTO>
     */
    public function listUnits(bool $onlyActive = true): array;

    /**
     * @return array<int>
     */
    public function getDescendantIds(int $unitId, bool $onlyActive = false): array;

    /**
     * @return array<int>
     */
    public function getAncestorIds(int $unitId): array;
}
