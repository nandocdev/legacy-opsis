<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Enums\AssetStatus;

readonly class UpdateAssetDTO
{
    public function __construct(
        public ?int $categoryId = null,
        public ?int $brandId = null,
        public ?string $description = null,
        public ?string $model = null,
        public ?string $serialNumber = null,
        public ?string $assetNumber = null,
        public ?AssetStatus $status = null,
        public ?AssetCondition $condition = null,
        public ?string $acquisitionDate = null,
        public ?string $acquisitionValue = null,
        public ?string $currency = null,
        public ?string $observations = null,
        public ?int $updatedBy = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            categoryId: array_key_exists('category_id', $data) && $data['category_id'] !== '' && $data['category_id'] !== null ? (int) $data['category_id'] : null,
            brandId: array_key_exists('brand_id', $data) ? ($data['brand_id'] !== '' && $data['brand_id'] !== null ? (int) $data['brand_id'] : null) : null,
            description: array_key_exists('description', $data) && $data['description'] !== null ? trim((string) $data['description']) : null,
            model: array_key_exists('model', $data) && $data['model'] !== null && $data['model'] !== '' ? trim((string) $data['model']) : null,
            serialNumber: array_key_exists('serial_number', $data) && $data['serial_number'] !== null && $data['serial_number'] !== '' ? trim((string) $data['serial_number']) : null,
            assetNumber: array_key_exists('asset_number', $data) && $data['asset_number'] !== null && $data['asset_number'] !== '' ? trim((string) $data['asset_number']) : null,
            status: isset($data['status']) && $data['status'] !== null && $data['status'] !== '' ? ($data['status'] instanceof AssetStatus ? $data['status'] : AssetStatus::from((string) $data['status'])) : null,
            condition: isset($data['condition']) && $data['condition'] !== null && $data['condition'] !== '' ? ($data['condition'] instanceof AssetCondition ? $data['condition'] : AssetCondition::from((string) $data['condition'])) : null,
            acquisitionDate: array_key_exists('acquisition_date', $data) && $data['acquisition_date'] !== '' && $data['acquisition_date'] !== null ? (string) $data['acquisition_date'] : null,
            acquisitionValue: array_key_exists('acquisition_value', $data) && $data['acquisition_value'] !== '' && $data['acquisition_value'] !== null ? (string) $data['acquisition_value'] : null,
            currency: array_key_exists('currency', $data) && $data['currency'] !== '' && $data['currency'] !== null ? strtoupper(substr(trim((string) $data['currency']), 0, 3)) : null,
            observations: array_key_exists('observations', $data) && $data['observations'] !== null ? (string) $data['observations'] : null,
            updatedBy: isset($data['updated_by']) && $data['updated_by'] !== '' && $data['updated_by'] !== null ? (int) $data['updated_by'] : null,
        );
    }

    /** @return array<string, mixed> */
    public function toUpdateArray(): array
    {
        $payload = [];
        if ($this->categoryId !== null) {
            $payload['category_id'] = $this->categoryId;
        }
        if ($this->brandId !== null) {
            $payload['brand_id'] = $this->brandId;
        }
        if ($this->description !== null) {
            $payload['description'] = $this->description;
        }
        if ($this->model !== null) {
            $payload['model'] = $this->model;
        }
        if ($this->serialNumber !== null) {
            $payload['serial_number'] = $this->serialNumber;
        }
        if ($this->assetNumber !== null) {
            $payload['asset_number'] = $this->assetNumber;
        }
        if ($this->status !== null) {
            $payload['status'] = $this->status->value;
        }
        if ($this->condition !== null) {
            $payload['condition'] = $this->condition->value;
        }
        if ($this->acquisitionDate !== null) {
            $payload['acquisition_date'] = $this->acquisitionDate;
        }
        if ($this->acquisitionValue !== null) {
            $payload['acquisition_value'] = $this->acquisitionValue;
        }
        if ($this->currency !== null) {
            $payload['currency'] = $this->currency;
        }
        if ($this->observations !== null) {
            $payload['observations'] = $this->observations;
        }
        if ($this->updatedBy !== null) {
            $payload['updated_by'] = $this->updatedBy;
        }

        return $payload;
    }
}
