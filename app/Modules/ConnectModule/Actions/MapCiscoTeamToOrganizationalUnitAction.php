<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Actions;

use App\Modules\ConnectModule\Models\ConnectOrganizationalUnitMapping;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class MapCiscoTeamToOrganizationalUnitAction
{
    public function __construct(
        private readonly OrganizationalUnitLookupInterface $unitLookup,
    ) {}

    public function execute(int $mappingId, int $organizationalUnitId): ConnectOrganizationalUnitMapping
    {
        $unit = $this->unitLookup->findById($organizationalUnitId);
        if ($unit === null) {
            throw new DomainException("La unidad organizacional #{$organizationalUnitId} no existe.");
        }

        if (! $unit->isActive) {
            throw new DomainException("La unidad organizacional #{$organizationalUnitId} está inactiva.");
        }

        return DB::transaction(function () use ($mappingId, $organizationalUnitId): ConnectOrganizationalUnitMapping {
            $mapping = ConnectOrganizationalUnitMapping::query()->lockForUpdate()->findOrFail($mappingId);
            $mapping->update([
                'organizational_unit_id' => $organizationalUnitId,
                'sync_status' => 'synced',
            ]);

            return $mapping;
        });
    }
}
