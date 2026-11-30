<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetMaintenance;
use App\Modules\InventoryModule\DTOs\CloseAssetMaintenanceDTO;
use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Enums\AssetMovementType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetMaintenanceClosed;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use Illuminate\Support\Facades\DB;

class CloseAssetMaintenanceAction
{
    use GuardsAssetMaintenance;

    public function execute(CloseAssetMaintenanceDTO $dto): AssetMaintenance
    {
        $maintenance = DB::transaction(function () use ($dto): AssetMaintenance {
            $maintenance = AssetMaintenance::query()->whereKey($dto->maintenanceId)->lockForUpdate()->firstOrFail();

            $this->assertTransition($maintenance, [AssetMaintenanceStatus::Completed], 'cerrar');

            if (! in_array($dto->resultStatus, [AssetStatus::Available, AssetStatus::Assigned, AssetStatus::Damaged, AssetStatus::Retired], true)) {
                throw AssetDomainException::invalidMaintenanceResult($dto->resultStatus->value);
            }

            if (! $this->userExists($dto->closedBy)) {
                throw AssetDomainException::userNotFound($dto->closedBy);
            }

            $asset = $this->lockAsset((int) $maintenance->asset_id);
            $this->assertAssetStillInMaintenance($asset);

            $hasActiveAssignment = AssetAssignment::query()->forAsset($asset->id)->active()->exists();

            $allowed = $hasActiveAssignment
                ? [AssetStatus::Assigned, AssetStatus::Damaged, AssetStatus::Retired]
                : [AssetStatus::Available, AssetStatus::Damaged, AssetStatus::Retired];

            if (! in_array($dto->resultStatus, $allowed, true)) {
                throw AssetDomainException::maintenanceResultIncompatibleWithCustody($dto->resultStatus->value);
            }

            $previousCondition = $asset->condition->value;

            $labor = $dto->laborCost ?? $maintenance->labor_cost;
            $materials = $dto->materialsCost ?? $maintenance->materials_cost;
            $external = $dto->externalCost ?? $maintenance->external_cost;

            foreach (['labor_cost' => $labor, 'materials_cost' => $materials, 'external_cost' => $external] as $field => $value) {
                if ($value !== null && (! is_numeric((string) $value) || (float) $value < 0)) {
                    throw new AssetDomainException("El costo {$field} debe ser un importe no negativo.");
                }
            }

            $actual = $labor === null && $materials === null && $external === null
                ? null
                : (string) ((float) ($labor ?? 0) + (float) ($materials ?? 0) + (float) ($external ?? 0));

            $maintenance->fill([
                'status' => AssetMaintenanceStatus::Closed->value,
                'closed_at' => now(),
                'closed_by' => $dto->closedBy,
                'condition_at_close' => $dto->conditionAtClose->value,
                'result_status' => $dto->resultStatus->value,
                'labor_cost' => $labor,
                'materials_cost' => $materials,
                'external_cost' => $external,
                'actual_cost' => $actual,
                'observations' => $dto->comments !== null
                    ? trim(($maintenance->observations !== null ? $maintenance->observations."\n" : '').$dto->comments)
                    : $maintenance->observations,
            ]);
            $maintenance->save();

            if ($dto->resultStatus === AssetStatus::Retired && $hasActiveAssignment) {
                $current = AssetAssignment::query()->forAsset($asset->id)->active()->lockForUpdate()->first();
                if ($current !== null) {
                    $current->fill([
                        'ended_at' => now(),
                        'ended_by' => $dto->closedBy,
                        'end_reason' => "Baja por mantenimiento {$maintenance->maintenance_number}",
                    ]);
                    $current->save();
                }
            }

            $asset->fill([
                'status' => $dto->resultStatus->value,
                'condition' => $dto->conditionAtClose->value,
            ]);

            if ($dto->resultStatus === AssetStatus::Retired) {
                $asset->fill([
                    'custodian_type' => null,
                    'custodian_employee_id' => null,
                    'custodian_unit_id' => null,
                ]);
            }

            $asset->save();

            $asset->movements()->create([
                'movement_type' => AssetMovementType::MaintenanceClosed->value,
                'occurred_at' => now(),
                'performed_by' => $dto->closedBy,
                'source_unit_id' => $asset->organizational_unit_id,
                'destination_unit_id' => $asset->organizational_unit_id,
                'source_location_id' => $asset->location_id,
                'destination_location_id' => $asset->location_id,
                'previous_status' => AssetStatus::InMaintenance->value,
                'new_status' => $dto->resultStatus->value,
                'previous_condition' => $previousCondition,
                'new_condition' => $dto->conditionAtClose->value,
                'reference_type' => 'maintenance',
                'reference_id' => $maintenance->id,
                'description' => "Cierre de mantenimiento {$maintenance->maintenance_number} de {$asset->code}",
                'metadata' => $this->documentMetadata($maintenance),
            ]);

            return $maintenance->refresh();
        });

        event(new AssetMaintenanceClosed(
            maintenanceId: (int) $maintenance->id,
            maintenanceNumber: (string) $maintenance->maintenance_number,
            assetId: (int) $maintenance->asset_id,
            resultStatus: $dto->resultStatus->value,
            performedBy: $dto->closedBy,
        ));

        return $maintenance;
    }

    private function assertAssetStillInMaintenance(Asset $asset): void
    {
        if ($asset->status !== AssetStatus::InMaintenance) {
            throw AssetDomainException::assetNotEligibleForMaintenance($asset->code, $asset->status->value);
        }
    }

    /** @return array<string, mixed> */
    private function documentMetadata(AssetMaintenance $maintenance): array
    {
        if ($maintenance->document_file_ids === null) {
            return ['maintenance_number' => $maintenance->maintenance_number];
        }

        return ['documents' => $maintenance->document_file_ids, 'maintenance_number' => $maintenance->maintenance_number];
    }
}
