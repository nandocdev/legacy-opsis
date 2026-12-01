<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Enums\AssetStatus;

readonly class ReturnAssetDTO
{
    public function __construct(
        public int $assetId,
        public AssetCondition $conditionAtReturn,
        public AssetStatus $resultStatus,
        public int $endedBy,
        public ?int $receivedBy = null,
        public ?string $endReason = null,
        public ?string $observations = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $condition = $data['condition_at_return'] instanceof AssetCondition
            ? $data['condition_at_return']
            : AssetCondition::from((string) ($data['condition_at_return'] ?? ''));

        $status = $data['result_status'] instanceof AssetStatus
            ? $data['result_status']
            : AssetStatus::from((string) ($data['result_status'] ?? ''));

        return new self(
            assetId: (int) $data['asset_id'],
            conditionAtReturn: $condition,
            resultStatus: $status,
            endedBy: (int) $data['ended_by'],
            receivedBy: isset($data['received_by']) && $data['received_by'] !== null && $data['received_by'] !== ''
                ? (int) $data['received_by']
                : null,
            endReason: isset($data['end_reason']) && $data['end_reason'] !== '' && $data['end_reason'] !== null
                ? (string) $data['end_reason']
                : null,
            observations: isset($data['observations']) && $data['observations'] !== '' && $data['observations'] !== null
                ? (string) $data['observations']
                : null,
        );
    }
}
