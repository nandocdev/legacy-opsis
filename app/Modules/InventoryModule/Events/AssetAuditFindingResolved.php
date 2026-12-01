<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetAuditFindingResolved
{
    public function __construct(
        public int $auditId,
        public int $itemId,
        public string $resolutionStatus,
        public int $performedBy,
    ) {}
}
