<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetMaintenanceClosed
{
    public function __construct(
        public int $maintenanceId,
        public string $maintenanceNumber,
        public int $assetId,
        public string $resultStatus,
        public int $performedBy,
    ) {}
}
