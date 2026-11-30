<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetAuditStarted
{
    public function __construct(
        public int $auditId,
        public string $auditNumber,
        public int $expectedItems,
        public int $performedBy,
    ) {}
}
