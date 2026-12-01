<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetCustodianType;

readonly class AssignAssetDTO
{
    public function __construct(
        public int $assetId,
        public AssetCustodianType $custodianType,
        public int $organizationalUnitId,
        public int $locationId,
        public int $assignedBy,
        public ?int $custodianEmployeeId = null,
        public ?int $custodianUnitId = null,
        public ?int $receivedBy = null,
        public ?string $observations = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $type = $data['custodian_type'] instanceof AssetCustodianType
            ? $data['custodian_type']
            : AssetCustodianType::from((string) ($data['custodian_type'] ?? ''));

        return new self(
            assetId: (int) $data['asset_id'],
            custodianType: $type,
            organizationalUnitId: (int) $data['organizational_unit_id'],
            locationId: (int) $data['location_id'],
            assignedBy: (int) $data['assigned_by'],
            custodianEmployeeId: isset($data['custodian_employee_id']) && $data['custodian_employee_id'] !== null && $data['custodian_employee_id'] !== ''
                ? (int) $data['custodian_employee_id']
                : null,
            custodianUnitId: isset($data['custodian_unit_id']) && $data['custodian_unit_id'] !== null && $data['custodian_unit_id'] !== ''
                ? (int) $data['custodian_unit_id']
                : null,
            receivedBy: isset($data['received_by']) && $data['received_by'] !== null && $data['received_by'] !== ''
                ? (int) $data['received_by']
                : null,
            observations: isset($data['observations']) && $data['observations'] !== '' && $data['observations'] !== null
                ? (string) $data['observations']
                : null,
        );
    }
}
