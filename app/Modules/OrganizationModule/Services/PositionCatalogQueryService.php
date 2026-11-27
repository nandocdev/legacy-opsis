<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Services;

use App\Modules\OrganizationModule\Models\Position;
use App\Modules\OrganizationModule\Support\OrganizationalUnitMapper;
use App\Shared\Contracts\Organization\PositionCatalogQueryInterface;
use App\Shared\DTOs\Organization\PositionCatalogDTO;

class PositionCatalogQueryService implements PositionCatalogQueryInterface
{
    /**
     * @return array<int, PositionCatalogDTO>
     */
    public function getAll(bool $onlyActive = true): array
    {
        $positions = Position::query()
            ->when($onlyActive, fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        $dtos = [];
        foreach ($positions as $position) {
            $dtos[] = OrganizationalUnitMapper::positionToDTO($position);
        }

        return $dtos;
    }

    public function findById(int $positionId): ?PositionCatalogDTO
    {
        $position = Position::query()->find($positionId);

        return $position !== null ? OrganizationalUnitMapper::positionToDTO($position) : null;
    }

    public function findByCode(string $code): ?PositionCatalogDTO
    {
        $position = Position::query()->where('position_code', $code)->first();

        return $position !== null ? OrganizationalUnitMapper::positionToDTO($position) : null;
    }
}
