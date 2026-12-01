<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetCondition;

readonly class ReceiveAssetMaintenanceDTO
{
    public function __construct(
        public int $maintenanceId,
        public AssetCondition $conditionAtReceipt,
        public int $receivedBy,
        public ?string $observations = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $condition = $data['condition_at_receipt'] instanceof AssetCondition
            ? $data['condition_at_receipt']
            : AssetCondition::from((string) ($data['condition_at_receipt'] ?? ''));

        return new self(
            maintenanceId: (int) $data['maintenance_id'],
            conditionAtReceipt: $condition,
            receivedBy: (int) $data['received_by'],
            observations: isset($data['observations']) && $data['observations'] !== '' && $data['observations'] !== null ? (string) $data['observations'] : null,
        );
    }
}
