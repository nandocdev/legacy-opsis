<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetRegistered
{
    public function __construct(
        public int $assetId,
        public string $code,
        public int $categoryId,
        public int $organizationalUnitId,
        public int $locationId,
        public string $status,
        public int $performedBy,
    ) {}
}
