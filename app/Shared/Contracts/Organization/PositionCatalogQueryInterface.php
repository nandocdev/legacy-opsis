<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Organization;

use App\Shared\DTOs\Organization\PositionCatalogDTO;

interface PositionCatalogQueryInterface
{
    /**
     * @return array<int, PositionCatalogDTO>
     */
    public function getAll(bool $onlyActive = true): array;

    public function findById(int $positionId): ?PositionCatalogDTO;

    public function findByCode(string $code): ?PositionCatalogDTO;
}
