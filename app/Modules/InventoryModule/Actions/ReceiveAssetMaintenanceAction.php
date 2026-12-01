<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetMaintenance;
use App\Modules\InventoryModule\DTOs\ReceiveAssetMaintenanceDTO;
use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Enums\AssetMovementType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetMaintenanceReceived;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use Illuminate\Support\Facades\DB;

class ReceiveAssetMaintenanceAction
{
    use GuardsAssetMaintenance;

    public function execute(ReceiveAssetMaintenanceDTO $dto): AssetMaintenance
    {
        $maintenance = DB::transaction(function () use ($dto): AssetMaintenance {
            $maintenance = AssetMaintenance::query()->whereKey($dto->maintenanceId)->lockForUpdate()->firstOrFail();

            $this->assertTransition($maintenance, [AssetMaintenanceStatus::Requested, AssetMaintenanceStatus::Scheduled], 'recibir');

            $asset = $this->lockAsset((int) $maintenance->asset_id);
            $this->assertEligibleForNewMaintenance($asset, (int) $maintenance->id);

            if (! $this->userExists($dto->receivedBy)) {
                throw AssetDomainException::userNotFound($dto->receivedBy);
            }

            $previousStatus = $asset->status->value;
            $previousCondition = $asset->condition->value;

            $maintenance->fill([
                'status' => AssetMaintenanceStatus::Received->value,
                'received_at' => now(),
                'received_by' => $dto->receivedBy,
                'origin_unit_id' => $asset->organizational_unit_id,
                'origin_location_id' => $asset->location_id,
                'origin_custodian_employee_id' => $asset->custodian_employee_id,
                'origin_custodian_unit_id' => $asset->custodian_unit_id,
                'origin_status' => $previousStatus,
                'origin_condition' => $previousCondition,
                'condition_at_receipt' => $dto->conditionAtReceipt->value,
                'observations' => $dto->observations ?? $maintenance->observations,
            ]);
            $maintenance->save();

            $asset->fill(['status' => AssetStatus::InMaintenance->value]);
            $asset->save();

            $asset->movements()->create([
                'movement_type' => AssetMovementType::MaintenanceReceived->value,
                'occurred_at' => now(),
                'performed_by' => $dto->receivedBy,
                'source_unit_id' => $asset->organizational_unit_id,
                'destination_unit_id' => $asset->organizational_unit_id,
                'source_location_id' => $asset->location_id,
                'destination_location_id' => $asset->location_id,
                'previous_status' => $previousStatus,
                'new_status' => AssetStatus::InMaintenance->value,
                'previous_condition' => $previousCondition,
                'new_condition' => $dto->conditionAtReceipt->value,
                'reference_type' => 'maintenance',
                'reference_id' => $maintenance->id,
                'description' => "Recepción a mantenimiento {$maintenance->maintenance_number} de {$asset->code}",
                'metadata' => $this->documentMetadata($maintenance),
            ]);

            return $maintenance->refresh();
        });

        event(new AssetMaintenanceReceived(
            maintenanceId: (int) $maintenance->id,
            maintenanceNumber: (string) $maintenance->maintenance_number,
            assetId: (int) $maintenance->asset_id,
            performedBy: $dto->receivedBy,
        ));

        return $maintenance;
    }

    /** @return array<string, mixed>|null */
    private function documentMetadata(AssetMaintenance $maintenance): ?array
    {
        if ($maintenance->document_file_ids === null) {
            return ['maintenance_number' => $maintenance->maintenance_number];
        }

        return ['documents' => $maintenance->document_file_ids, 'maintenance_number' => $maintenance->maintenance_number];
    }
}
