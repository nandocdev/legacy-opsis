<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetMaintenancePriority;
use App\Modules\InventoryModule\Enums\AssetMaintenanceType;

readonly class CreateAssetMaintenanceDTO
{
    /**
     * @param  array<int>|null  $documentFileIds
     */
    public function __construct(
        public int $assetId,
        public AssetMaintenanceType $maintenanceType,
        public string $problemDescription,
        public int $requestedBy,
        public AssetMaintenancePriority $priority = AssetMaintenancePriority::Medium,
        public ?string $scheduledAt = null,
        public ?string $estimatedCost = null,
        public ?string $currency = null,
        public ?string $observations = null,
        public ?array $documentFileIds = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $type = $data['maintenance_type'] instanceof AssetMaintenanceType
            ? $data['maintenance_type']
            : AssetMaintenanceType::from((string) ($data['maintenance_type'] ?? ''));

        $priority = ! isset($data['priority']) || $data['priority'] === null || $data['priority'] === ''
            ? AssetMaintenancePriority::Medium
            : ($data['priority'] instanceof AssetMaintenancePriority
                ? $data['priority']
                : AssetMaintenancePriority::from((string) $data['priority']));

        $fileIds = null;
        if (isset($data['document_file_ids']) && is_array($data['document_file_ids'])) {
            $fileIds = array_values(array_unique(array_map(
                static fn ($id): int => (int) $id,
                array_filter($data['document_file_ids'], static fn ($id): bool => is_numeric($id) && (int) $id > 0)
            )));
        }

        return new self(
            assetId: (int) $data['asset_id'],
            maintenanceType: $type,
            problemDescription: trim((string) ($data['problem_description'] ?? '')),
            requestedBy: (int) $data['requested_by'],
            priority: $priority,
            scheduledAt: isset($data['scheduled_at']) && $data['scheduled_at'] !== '' && $data['scheduled_at'] !== null ? (string) $data['scheduled_at'] : null,
            estimatedCost: isset($data['estimated_cost']) && $data['estimated_cost'] !== '' && $data['estimated_cost'] !== null ? (string) $data['estimated_cost'] : null,
            currency: isset($data['currency']) && $data['currency'] !== '' && $data['currency'] !== null ? strtoupper(substr(trim((string) $data['currency']), 0, 3)) : null,
            observations: isset($data['observations']) && $data['observations'] !== '' && $data['observations'] !== null ? (string) $data['observations'] : null,
            documentFileIds: $fileIds === [] ? null : $fileIds,
        );
    }
}
