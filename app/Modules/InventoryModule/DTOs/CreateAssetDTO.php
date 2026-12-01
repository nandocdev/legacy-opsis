<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Enums\AssetCustodianType;
use App\Modules\InventoryModule\Enums\AssetStatus;

readonly class CreateAssetDTO
{
    public function __construct(
        public int $categoryId,
        public int $organizationalUnitId,
        public int $locationId,
        public string $description,
        public int $createdBy,
        public ?int $brandId = null,
        public ?string $code = null,
        public ?string $assetNumber = null,
        public ?string $model = null,
        public ?string $serialNumber = null,
        public ?AssetCustodianType $custodianType = null,
        public ?int $custodianEmployeeId = null,
        public ?int $custodianUnitId = null,
        public AssetStatus $status = AssetStatus::Available,
        public AssetCondition $condition = AssetCondition::Good,
        public ?string $acquisitionDate = null,
        public ?string $acquisitionValue = null,
        public ?string $currency = null,
        public ?string $observations = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            categoryId: (int) $data['category_id'],
            organizationalUnitId: (int) $data['organizational_unit_id'],
            locationId: (int) $data['location_id'],
            description: trim((string) $data['description']),
            createdBy: (int) $data['created_by'],
            brandId: isset($data['brand_id']) && $data['brand_id'] !== null && $data['brand_id'] !== '' ? (int) $data['brand_id'] : null,
            code: isset($data['code']) && $data['code'] !== '' ? trim((string) $data['code']) : null,
            assetNumber: isset($data['asset_number']) && $data['asset_number'] !== '' ? trim((string) $data['asset_number']) : null,
            model: isset($data['model']) && $data['model'] !== '' ? trim((string) $data['model']) : null,
            serialNumber: isset($data['serial_number']) && $data['serial_number'] !== '' ? trim((string) $data['serial_number']) : null,
            custodianType: isset($data['custodian_type']) && $data['custodian_type'] !== null && $data['custodian_type'] !== ''
                ? ($data['custodian_type'] instanceof AssetCustodianType ? $data['custodian_type'] : AssetCustodianType::from((string) $data['custodian_type']))
                : null,
            custodianEmployeeId: isset($data['custodian_employee_id']) && $data['custodian_employee_id'] !== null && $data['custodian_employee_id'] !== '' ? (int) $data['custodian_employee_id'] : null,
            custodianUnitId: isset($data['custodian_unit_id']) && $data['custodian_unit_id'] !== null && $data['custodian_unit_id'] !== '' ? (int) $data['custodian_unit_id'] : null,
            status: isset($data['status']) ? ($data['status'] instanceof AssetStatus ? $data['status'] : AssetStatus::from((string) $data['status'])) : AssetStatus::Available,
            condition: isset($data['condition']) ? ($data['condition'] instanceof AssetCondition ? $data['condition'] : AssetCondition::from((string) $data['condition'])) : AssetCondition::Good,
            acquisitionDate: isset($data['acquisition_date']) && $data['acquisition_date'] !== '' ? (string) $data['acquisition_date'] : null,
            acquisitionValue: isset($data['acquisition_value']) && $data['acquisition_value'] !== '' ? (string) $data['acquisition_value'] : null,
            currency: isset($data['currency']) && $data['currency'] !== '' ? strtoupper(substr(trim((string) $data['currency']), 0, 3)) : null,
            observations: isset($data['observations']) && $data['observations'] !== '' ? (string) $data['observations'] : null,
        );
    }
}
