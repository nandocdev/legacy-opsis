<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Enums\AssetStatus;

readonly class CloseAssetMaintenanceDTO
{
    public function __construct(
        public int $maintenanceId,
        public AssetStatus $resultStatus,
        public AssetCondition $conditionAtClose,
        public int $closedBy,
        public ?string $laborCost = null,
        public ?string $materialsCost = null,
        public ?string $externalCost = null,
        public ?string $comments = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $status = $data['result_status'] instanceof AssetStatus
            ? $data['result_status']
            : AssetStatus::from((string) ($data['result_status'] ?? ''));

        $condition = $data['condition_at_close'] instanceof AssetCondition
            ? $data['condition_at_close']
            : AssetCondition::from((string) ($data['condition_at_close'] ?? ''));

        $cost = static fn (string $key): ?string => isset($data[$key]) && $data[$key] !== '' && $data[$key] !== null ? (string) $data[$key] : null;

        return new self(
            maintenanceId: (int) $data['maintenance_id'],
            resultStatus: $status,
            conditionAtClose: $condition,
            closedBy: (int) $data['closed_by'],
            laborCost: $cost('labor_cost'),
            materialsCost: $cost('materials_cost'),
            externalCost: $cost('external_cost'),
            comments: isset($data['comments']) && $data['comments'] !== '' && $data['comments'] !== null ? (string) $data['comments'] : null,
        );
    }
}
