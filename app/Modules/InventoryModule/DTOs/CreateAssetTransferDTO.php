<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetCustodianType;

readonly class CreateAssetTransferDTO
{
    /**
     * @param  array<int>|null  $documentFileIds
     */
    public function __construct(
        public int $assetId,
        public int $destinationUnitId,
        public int $destinationLocationId,
        public AssetCustodianType $destinationCustodianType,
        public string $reason,
        public int $requestedBy,
        public ?int $destinationCustodianEmployeeId = null,
        public ?int $destinationCustodianUnitId = null,
        public ?string $observations = null,
        public ?array $documentFileIds = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $type = $data['destination_custodian_type'] instanceof AssetCustodianType
            ? $data['destination_custodian_type']
            : AssetCustodianType::from((string) ($data['destination_custodian_type'] ?? ''));

        $fileIds = null;
        if (isset($data['document_file_ids']) && is_array($data['document_file_ids'])) {
            $fileIds = array_values(array_unique(array_map(
                static fn ($id): int => (int) $id,
                array_filter($data['document_file_ids'], static fn ($id): bool => is_numeric($id) && (int) $id > 0)
            )));
        }

        return new self(
            assetId: (int) $data['asset_id'],
            destinationUnitId: (int) $data['destination_unit_id'],
            destinationLocationId: (int) $data['destination_location_id'],
            destinationCustodianType: $type,
            reason: trim((string) ($data['reason'] ?? '')),
            requestedBy: (int) $data['requested_by'],
            destinationCustodianEmployeeId: isset($data['destination_custodian_employee_id']) && $data['destination_custodian_employee_id'] !== null && $data['destination_custodian_employee_id'] !== ''
                ? (int) $data['destination_custodian_employee_id']
                : null,
            destinationCustodianUnitId: isset($data['destination_custodian_unit_id']) && $data['destination_custodian_unit_id'] !== null && $data['destination_custodian_unit_id'] !== ''
                ? (int) $data['destination_custodian_unit_id']
                : null,
            observations: isset($data['observations']) && $data['observations'] !== '' && $data['observations'] !== null
                ? (string) $data['observations']
                : null,
            documentFileIds: $fileIds === [] ? null : $fileIds,
        );
    }
}
