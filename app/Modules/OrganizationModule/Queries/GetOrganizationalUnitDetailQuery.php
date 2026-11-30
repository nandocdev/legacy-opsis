<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Queries;

use App\Modules\OrganizationModule\DTOs\OrganizationalUnitDetailDTO;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Support\OrganizationalUnitMapper;

class GetOrganizationalUnitDetailQuery
{
    public function __construct(
        private readonly GetOrganizationalAncestorsQuery $ancestorsQuery,
        private readonly GetOrganizationalDescendantsQuery $descendantsQuery,
    ) {}

    public function execute(int $unitId): ?OrganizationalUnitDetailDTO
    {
        $unit = OrganizationalUnit::query()
            ->with(['parent', 'children'])
            ->find($unitId);

        if ($unit === null) {
            return null;
        }

        $children = [];
        foreach ($unit->children as $child) {
            $children[] = OrganizationalUnitMapper::toDTO($child);
        }

        $ancestors = $this->ancestorsQuery->executeDTOs($unit->id);
        $descendantIds = $this->descendantsQuery->execute($unit->id);

        return new OrganizationalUnitDetailDTO(
            unit: OrganizationalUnitMapper::toDTO($unit),
            parent: $unit->parent ? OrganizationalUnitMapper::toDTO($unit->parent) : null,
            children: $children,
            ancestors: $ancestors,
            descendantCount: count($descendantIds),
            createdAt: $unit->created_at?->toDateTimeString(),
            updatedAt: $unit->updated_at?->toDateTimeString(),
        );
    }
}
