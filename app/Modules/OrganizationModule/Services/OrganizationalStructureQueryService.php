<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Services;

use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Queries\GetOrganizationalAncestorsQuery;
use App\Modules\OrganizationModule\Queries\GetOrganizationalDescendantsQuery;
use App\Modules\OrganizationModule\Queries\GetOrganizationalTreeQuery;
use App\Modules\OrganizationModule\Support\OrganizationalUnitMapper;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\DTOs\Organization\OrganizationalTreeDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;

class OrganizationalStructureQueryService implements OrganizationalStructureQueryInterface
{
    public function __construct(
        private readonly GetOrganizationalTreeQuery $treeQuery,
        private readonly GetOrganizationalDescendantsQuery $descendantsQuery,
        private readonly GetOrganizationalAncestorsQuery $ancestorsQuery,
    ) {}

    public function getTree(bool $onlyActive = false): OrganizationalTreeDTO
    {
        return $this->treeQuery->execute($onlyActive);
    }

    public function getUnit(int $unitId): ?OrganizationalUnitDTO
    {
        $unit = OrganizationalUnit::query()->find($unitId);

        return $unit !== null ? OrganizationalUnitMapper::toDTO($unit) : null;
    }

    public function listUnits(bool $onlyActive = true): array
    {
        $query = OrganizationalUnit::query()->orderBy('name');

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->get()
            ->map(static fn (OrganizationalUnit $unit): OrganizationalUnitDTO => OrganizationalUnitMapper::toDTO($unit))
            ->all();
    }

    /**
     * @return array<int>
     */
    public function getDescendantIds(int $unitId, bool $onlyActive = false): array
    {
        return $this->descendantsQuery->execute($unitId, $onlyActive);
    }

    /**
     * @return array<int>
     */
    public function getAncestorIds(int $unitId): array
    {
        return $this->ancestorsQuery->execute($unitId);
    }
}
