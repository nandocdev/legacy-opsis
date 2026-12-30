<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\Enums\AssetCustodianType;
use App\Modules\InventoryModule\Enums\AssetMovementType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetRegistered;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use Illuminate\Support\Facades\DB;

class CreateAssetAction
{
    public function execute(CreateAssetDTO $dto): Asset
    {
        $asset = DB::transaction(function () use ($dto): Asset {
            $category = AssetCategory::query()->where('id', $dto->categoryId)->where('is_active', true)->first();
            if ($category === null) {
                throw AssetDomainException::categoryNotFound($dto->categoryId);
            }

            $location = AssetLocation::query()->where('id', $dto->locationId)->where('is_active', true)->first();
            if ($location === null) {
                throw AssetDomainException::locationNotFound($dto->locationId);
            }

            $unit = app(OrganizationalStructureQueryInterface::class)->getUnit($dto->organizationalUnitId);
            if ($unit === null) {
                throw AssetDomainException::unitNotFound($dto->organizationalUnitId);
            }

            $this->validateCustodian($dto->custodianType?->value, $dto->custodianEmployeeId, $dto->custodianUnitId);

            $code = $dto->code ?? $this->nextCode();
            if (Asset::query()->where('code', $code)->exists()) {
                throw AssetDomainException::duplicateCode($code);
            }

            if ($dto->assetNumber !== null && Asset::query()->whereNull('deleted_at')->where('asset_number', $dto->assetNumber)->exists()) {
                throw AssetDomainException::duplicateAssetNumber($dto->assetNumber);
            }

            if ($dto->status === AssetStatus::Retired) {
                throw new AssetDomainException('Un bien no puede registrarse directamente en baja.');
            }

            $asset = Asset::query()->create([
                'code' => $code,
                'asset_number' => $dto->assetNumber,
                'category_id' => $dto->categoryId,
                'brand_id' => $dto->brandId,
                'description' => $dto->description,
                'model' => $dto->model,
                'serial_number' => $dto->serialNumber,
                'organizational_unit_id' => $dto->organizationalUnitId,
                'location_id' => $dto->locationId,
                'custodian_type' => $dto->custodianType?->value,
                'custodian_employee_id' => $dto->custodianEmployeeId,
                'custodian_unit_id' => $dto->custodianUnitId,
                'status' => $dto->status->value,
                'condition' => $dto->condition->value,
                'acquisition_date' => $dto->acquisitionDate,
                'acquisition_value' => $dto->acquisitionValue,
                'currency' => $dto->currency,
                'observations' => $dto->observations,
                'created_by' => $dto->createdBy,
            ]);

            $asset->movements()->create([
                'movement_type' => AssetMovementType::Registered->value,
                'occurred_at' => now(),
                'performed_by' => $dto->createdBy,
                'destination_unit_id' => $asset->organizational_unit_id,
                'destination_location_id' => $asset->location_id,
                'new_status' => $asset->status->value,
                'new_condition' => $asset->condition->value,
                'description' => "Registro inicial {$asset->code}",
            ]);

            return $asset;
        });

        event(new AssetRegistered(
            assetId: (int) $asset->id,
            code: (string) $asset->code,
            categoryId: (int) $asset->category_id,
            organizationalUnitId: (int) $asset->organizational_unit_id,
            locationId: (int) $asset->location_id,
            status: $asset->status->value,
            performedBy: (int) $asset->created_by,
        ));

        return $asset;
    }

    private function validateCustodian(?string $type, ?int $employeeId, ?int $unitId): void
    {
        if ($type === null) {
            return;
        }

        $valid = ($type === AssetCustodianType::Employee->value && $employeeId !== null && $unitId === null)
            || ($type === AssetCustodianType::OrganizationalUnit->value && $unitId !== null && $employeeId === null);

        if (! $valid) {
            throw AssetDomainException::invalidCustodian();
        }
    }

    private function nextCode(): string
    {
        $last = Asset::query()->withTrashed()->where('code', 'like', 'INV-%')->orderByDesc('id')->value('code');

        $next = 1;
        if (is_string($last) && preg_match('/INV-(\d+)/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return sprintf('INV-%06d', $next);
    }
}
