<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetAuditScope;

readonly class CreateAssetAuditDTO
{
    /**
     * @param  array<int>|null  $scopeAssetIds
     * @param  array<int>|null  $documentFileIds
     */
    public function __construct(
        public string $name,
        public AssetAuditScope $scopeType,
        public int $responsibleUserId,
        public int $createdBy,
        public ?string $description = null,
        public ?int $scopeUnitId = null,
        public ?int $scopeLocationId = null,
        public ?array $scopeAssetIds = null,
        public ?string $scheduledAt = null,
        public ?string $observations = null,
        public ?array $documentFileIds = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $scope = $data['scope_type'] instanceof AssetAuditScope
            ? $data['scope_type']
            : AssetAuditScope::from((string) ($data['scope_type'] ?? ''));

        $assetIds = null;
        if (isset($data['scope_asset_ids']) && is_array($data['scope_asset_ids'])) {
            $assetIds = array_values(array_unique(array_map(
                static fn ($id): int => (int) $id,
                array_filter($data['scope_asset_ids'], static fn ($id): bool => is_numeric($id) && (int) $id > 0)
            )));
        }

        return new self(
            name: trim((string) ($data['name'] ?? '')),
            scopeType: $scope,
            responsibleUserId: (int) $data['responsible_user_id'],
            createdBy: (int) $data['created_by'],
            description: isset($data['description']) && $data['description'] !== '' && $data['description'] !== null ? (string) $data['description'] : null,
            scopeUnitId: isset($data['scope_unit_id']) && $data['scope_unit_id'] !== null && $data['scope_unit_id'] !== '' ? (int) $data['scope_unit_id'] : null,
            scopeLocationId: isset($data['scope_location_id']) && $data['scope_location_id'] !== null && $data['scope_location_id'] !== '' ? (int) $data['scope_location_id'] : null,
            scopeAssetIds: $assetIds === [] ? null : $assetIds,
            scheduledAt: isset($data['scheduled_at']) && $data['scheduled_at'] !== '' && $data['scheduled_at'] !== null ? (string) $data['scheduled_at'] : null,
            observations: isset($data['observations']) && $data['observations'] !== '' && $data['observations'] !== null ? (string) $data['observations'] : null,
            documentFileIds: null,
        );
    }
}
