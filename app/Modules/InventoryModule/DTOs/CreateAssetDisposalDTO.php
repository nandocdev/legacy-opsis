<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetDisposalMethod;
use App\Modules\InventoryModule\Enums\AssetDisposalReason;

readonly class CreateAssetDisposalDTO
{
    /**
     * @param  array<int>|null  $documentFileIds
     */
    public function __construct(
        public int $assetId,
        public AssetDisposalReason $reason,
        public AssetDisposalMethod $method,
        public string $justification,
        public int $requestedBy,
        public ?int $sourceMaintenanceId = null,
        public ?int $sourceFindingId = null,
        public ?string $observations = null,
        public ?array $documentFileIds = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $reason = $data['reason'] instanceof AssetDisposalReason
            ? $data['reason']
            : AssetDisposalReason::from((string) ($data['reason'] ?? ''));

        $method = $data['method'] instanceof AssetDisposalMethod
            ? $data['method']
            : AssetDisposalMethod::from((string) ($data['method'] ?? ''));

        $fileIds = null;
        if (isset($data['document_file_ids']) && is_array($data['document_file_ids'])) {
            $fileIds = array_values(array_unique(array_map(
                static fn ($id): int => (int) $id,
                array_filter($data['document_file_ids'], static fn ($id): bool => is_numeric($id) && (int) $id > 0)
            )));
        }

        return new self(
            assetId: (int) $data['asset_id'],
            reason: $reason,
            method: $method,
            justification: trim((string) ($data['justification'] ?? '')),
            requestedBy: (int) $data['requested_by'],
            sourceMaintenanceId: isset($data['source_maintenance_id']) && $data['source_maintenance_id'] !== null && $data['source_maintenance_id'] !== ''
                ? (int) $data['source_maintenance_id']
                : null,
            sourceFindingId: isset($data['source_finding_id']) && $data['source_finding_id'] !== null && $data['source_finding_id'] !== ''
                ? (int) $data['source_finding_id']
                : null,
            observations: isset($data['observations']) && $data['observations'] !== '' && $data['observations'] !== null ? (string) $data['observations'] : null,
            documentFileIds: $fileIds === [] ? null : $fileIds,
        );
    }
}
