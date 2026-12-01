<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetUpdated
{
    public function __construct(
        public int $assetId,
        public string $code,
        public int $performedBy,
    ) {}
}
