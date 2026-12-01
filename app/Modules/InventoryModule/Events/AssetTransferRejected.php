<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetTransferRejected
{
    public function __construct(
        public int $transferId,
        public string $transferNumber,
        public int $assetId,
        public int $performedBy,
    ) {}
}
