<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Enums\AssetStatus;

readonly class CancelAssetMaintenanceDTO
{
    public function __construct(
        public int $maintenanceId,
        public int $cancelledBy,
        public string $cancellationReason,
        public ?AssetStatus $resolutionStatus = null,
        public ?AssetCondition $resolutionCondition = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $status = ! isset($data['resolution_status']) || $data['resolution_status'] === null || $data['resolution_status'] === ''
            ? null
            : ($data['resolution_status'] instanceof AssetStatus
                ? $data['resolution_status']
                : AssetStatus::from((string) $data['resolution_status']));

        $condition = ! isset($data['resolution_condition']) || $data['resolution_condition'] === null || $data['resolution_condition'] === ''
            ? null
            : ($data['resolution_condition'] instanceof AssetCondition
                ? $data['resolution_condition']
                : AssetCondition::from((string) $data['resolution_condition']));

        return new self(
            maintenanceId: (int) $data['maintenance_id'],
            cancelledBy: (int) $data['cancelled_by'],
            cancellationReason: trim((string) ($data['cancellation_reason'] ?? '')),
            resolutionStatus: $status,
            resolutionCondition: $condition,
        );
    }
}
