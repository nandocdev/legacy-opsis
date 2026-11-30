<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetTransferRequested
{
    public function __construct(
        public int $transferId,
        public string $transferNumber,
        public int $assetId,
        public string $transferType,
        public bool $requiresApproval,
        public int $performedBy,
    ) {}
}
