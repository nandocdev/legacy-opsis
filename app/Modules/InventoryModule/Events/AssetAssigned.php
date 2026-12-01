<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Events;

readonly class AssetAssigned
{
    public function __construct(
        public int $assetId,
        public int $assignmentId,
        public string $custodianType,
        public ?int $custodianEmployeeId,
        public ?int $custodianUnitId,
        public int $organizationalUnitId,
        public int $locationId,
        public int $performedBy,
    ) {}
}
