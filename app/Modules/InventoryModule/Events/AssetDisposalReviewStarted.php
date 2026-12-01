<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetDisposalReviewStarted
{
    public function __construct(
        public int $disposalId,
        public string $disposalNumber,
        public int $assetId,
        public int $performedBy,
    ) {}
}
