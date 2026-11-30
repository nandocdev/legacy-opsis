<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Queries;

use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Support\OrganizationalUnitMapper;
use App\Shared\DTOs\Organization\OrganizationalTreeDTO;
use App\Shared\DTOs\Organization\OrganizationalTreeNodeDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;

class GetOrganizationalTreeQuery
{
    public function execute(bool $onlyActive = false): OrganizationalTreeDTO
    {
        $units = OrganizationalUnit::query()
            ->when($onlyActive, fn ($q) => $q->active())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($units->isEmpty()) {
            return new OrganizationalTreeDTO(roots: [], totalUnits: 0);
        }

        $dtosById = [];
        $childrenByParent = [];

        foreach ($units as $unit) {
            $dto = OrganizationalUnitMapper::toDTO($unit);
            $dtosById[$dto->id] = $dto;
        }

        foreach ($dtosById as $dto) {
            $parentKey = ($dto->parentId !== null && isset($dtosById[$dto->parentId]))
                ? $dto->parentId
                : 0;
            $childrenByParent[$parentKey][] = $dto;
        }

        $buildNodes = function (int $parentId, int $depth) use (&$buildNodes, &$childrenByParent): array {
            $nodes = [];
            foreach ($childrenByParent[$parentId] ?? [] as $dto) {
                /** @var OrganizationalUnitDTO $dto */
                $nodes[] = new OrganizationalTreeNodeDTO(
                    unit: $dto,
                    depth: $depth,
                    children: $buildNodes($dto->id, $depth + 1),
                );
            }

            return $nodes;
        };

        return new OrganizationalTreeDTO(
            roots: $buildNodes(0, 0),
            totalUnits: count($dtosById),
        );
    }
}
