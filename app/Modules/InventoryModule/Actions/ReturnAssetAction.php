<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\DTOs\ReturnAssetDTO;
use App\Modules\InventoryModule\Enums\AssetMovementType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetReturned;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAssignment;
use Illuminate\Support\Facades\DB;

class ReturnAssetAction
{
    public function execute(ReturnAssetDTO $dto): AssetAssignment
    {
        $assignment = DB::transaction(function () use ($dto): AssetAssignment {
            $asset = Asset::query()->whereKey($dto->assetId)->lockForUpdate()->firstOrFail();

            $assignment = AssetAssignment::query()
                ->forAsset($asset->id)
                ->active()
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                throw AssetDomainException::noActiveAssignment($asset->code);
            }

            if (! in_array($dto->resultStatus, [AssetStatus::Available, AssetStatus::InMaintenance, AssetStatus::Damaged], true)) {
                throw AssetDomainException::invalidReturnStatus($dto->resultStatus->value);
            }

            if (! DB::table('users')->where('id', $dto->endedBy)->exists()) {
                throw AssetDomainException::userNotFound($dto->endedBy);
            }

            if ($dto->receivedBy !== null && ! DB::table('users')->where('id', $dto->receivedBy)->exists()) {
                throw AssetDomainException::userNotFound($dto->receivedBy);
            }

            $previousStatus = $asset->status->value;
            $previousCondition = $asset->condition->value;

            $assignment->fill([
                'ended_at' => now(),
                'ended_by' => $dto->endedBy,
                'received_by' => $dto->receivedBy,
                'condition_at_return' => $dto->conditionAtReturn->value,
                'end_reason' => $dto->endReason,
                'observations' => $dto->observations ?? $assignment->observations,
            ]);
            $assignment->save();

            $asset->fill([
                'custodian_type' => null,
                'custodian_employee_id' => null,
                'custodian_unit_id' => null,
                'status' => $dto->resultStatus->value,
                'condition' => $dto->conditionAtReturn->value,
            ]);
            $asset->save();

            $asset->movements()->create([
                'movement_type' => AssetMovementType::Returned->value,
                'occurred_at' => now(),
                'performed_by' => $dto->endedBy,
                'source_unit_id' => $asset->organizational_unit_id,
                'destination_unit_id' => $asset->organizational_unit_id,
                'source_location_id' => $asset->location_id,
                'destination_location_id' => $asset->location_id,
                'previous_status' => $previousStatus,
                'new_status' => $dto->resultStatus->value,
                'previous_condition' => $previousCondition,
                'new_condition' => $dto->conditionAtReturn->value,
                'reference_type' => 'assignment',
                'reference_id' => $assignment->id,
                'description' => "Devolución de {$asset->code}",
            ]);

            return $assignment;
        });

        event(new AssetReturned(
            assetId: (int) $assignment->asset_id,
            assignmentId: (int) $assignment->id,
            conditionAtReturn: (string) $assignment->condition_at_return,
            resultStatus: $dto->resultStatus->value,
            performedBy: $dto->endedBy,
        ));

        return $assignment;
    }
}
