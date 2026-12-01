<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetAuditFindingRegistered
{
    public function __construct(
        public int $auditId,
        public int $itemId,
        public string $findingType,
        public int $performedBy,
    ) {}
}
