<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetMaintenanceScheduled
{
    public function __construct(
        public int $maintenanceId,
        public string $maintenanceNumber,
        public int $assetId,
        public int $performedBy,
    ) {}
}
