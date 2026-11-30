<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\DTOs\UpdateAssetDTO;
use App\Modules\InventoryModule\Enums\AssetMovementType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetUpdated;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetCategory;
use Illuminate\Support\Facades\DB;

class UpdateAssetAction
{
    public function execute(Asset $asset, UpdateAssetDTO $dto): Asset
    {
        if ($asset->status === AssetStatus::Retired) {
            throw AssetDomainException::retiredIsImmutable();
        }

        $updated = DB::transaction(function () use ($asset, $dto): Asset {
            $payload = $dto->toUpdateArray();

            if (array_key_exists('category_id', $payload)) {
                $exists = AssetCategory::query()->where('id', $payload['category_id'])->where('is_active', true)->exists();
                if (! $exists) {
                    throw AssetDomainException::categoryNotFound($payload['category_id']);
                }
            }

            if (array_key_exists('asset_number', $payload) && $payload['asset_number'] !== null) {
                $dup = Asset::query()->whereNull('deleted_at')
                    ->where('asset_number', $payload['asset_number'])
                    ->where('id', '!=', $asset->id)
                    ->exists();
                if ($dup) {
                    throw AssetDomainException::duplicateAssetNumber($payload['asset_number']);
                }
            }

            $previousStatus = $asset->status->value;
            $previousCondition = $asset->condition->value;

            // La edición descriptiva no mueve custodia/ubicación/adscripción (spec 5.4).
            unset($payload['organizational_unit_id'], $payload['location_id'], $payload['custodian_type']);

            $asset->fill($payload);
            if ($asset->isDirty()) {
                $asset->save();

                $asset->movements()->create([
                    'movement_type' => AssetMovementType::Other->value,
                    'occurred_at' => now(),
                    'performed_by' => $dto->updatedBy ?? (int) $asset->created_by,
                    'previous_status' => $previousStatus,
                    'new_status' => $asset->status->value,
                    'previous_condition' => $previousCondition,
                    'new_condition' => $asset->condition->value,
                    'description' => "Edición descriptiva {$asset->code}",
                ]);
            }

            return $asset->refresh();
        });

        event(new AssetUpdated(
            assetId: (int) $updated->id,
            code: (string) $updated->code,
            performedBy: (int) ($dto->updatedBy ?? $updated->created_by),
        ));

        return $updated;
    }
}
