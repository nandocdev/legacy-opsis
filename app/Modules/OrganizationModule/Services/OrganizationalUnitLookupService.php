<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Services;

use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Support\OrganizationalUnitMapper;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;

class OrganizationalUnitLookupService implements OrganizationalUnitLookupInterface
{
    public function findById(int $unitId): ?OrganizationalUnitDTO
    {
        $unit = OrganizationalUnit::query()->find($unitId);

        return $unit !== null ? OrganizationalUnitMapper::toDTO($unit) : null;
    }

    public function findByCode(string $code): ?OrganizationalUnitDTO
    {
        $unit = OrganizationalUnit::query()->where('code', $code)->first();

        return $unit !== null ? OrganizationalUnitMapper::toDTO($unit) : null;
    }

    public function existsActive(int $unitId): bool
    {
        return OrganizationalUnit::query()
            ->where('id', $unitId)
            ->where('is_active', true)
            ->exists();
    }
}
