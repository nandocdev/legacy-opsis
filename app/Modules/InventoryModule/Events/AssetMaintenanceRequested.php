<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetMaintenanceRequested
{
    public function __construct(
        public int $maintenanceId,
        public string $maintenanceNumber,
        public int $assetId,
        public string $maintenanceType,
        public int $performedBy,
    ) {}
}
