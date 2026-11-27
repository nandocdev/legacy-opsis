<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Organization;

use App\Shared\DTOs\Organization\OrganizationalUnitDTO;

interface OrganizationalUnitLookupInterface
{
    public function findById(int $unitId): ?OrganizationalUnitDTO;

    public function findByCode(string $code): ?OrganizationalUnitDTO;

    public function existsActive(int $unitId): bool;
}
