<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetMaintenance;
use App\Modules\InventoryModule\DTOs\CancelAssetMaintenanceDTO;
use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Enums\AssetMovementType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetMaintenanceCancelled;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use Illuminate\Support\Facades\DB;

class CancelAssetMaintenanceAction
{
    use GuardsAssetMaintenance;

    public function execute(CancelAssetMaintenanceDTO $dto): AssetMaintenance
    {
        if ($dto->cancellationReason === '') {
            throw new AssetDomainException('La cancelación del mantenimiento exige registrar el motivo.');
        }

        $maintenance = DB::transaction(function () use ($dto): AssetMaintenance {
            $maintenance = AssetMaintenance::query()->whereKey($dto->maintenanceId)->lockForUpdate()->firstOrFail();

            $this->assertTransition($maintenance, [
                AssetMaintenanceStatus::Requested,
                AssetMaintenanceStatus::Scheduled,
                AssetMaintenanceStatus::Received,
                AssetMaintenanceStatus::InProgress,
                AssetMaintenanceStatus::Completed,
            ], 'cancelar');

            if (! $this->userExists($dto->cancelledBy)) {
                throw AssetDomainException::userNotFound($dto->cancelledBy);
            }

            $received = in_array($maintenance->status, [
                AssetMaintenanceStatus::Received,
                AssetMaintenanceStatus::InProgress,
                AssetMaintenanceStatus::Completed,
            ], true);

            $previousCondition = null;

            if ($received) {
                if ($dto->resolutionStatus === null || $dto->resolutionCondition === null) {
                    throw AssetDomainException::maintenanceResolutionRequired();
                }

                if (! in_array($dto->resolutionStatus, [AssetStatus::Available, AssetStatus::Assigned, AssetStatus::Damaged, AssetStatus::Retired], true)) {
                    throw AssetDomainException::invalidMaintenanceResult($dto->resolutionStatus->value);
                }

                $asset = $this->lockAsset((int) $maintenance->asset_id);
                $previousCondition = $asset->condition->value;

                $hasActiveAssignment = AssetAssignment::query()->forAsset($asset->id)->active()->exists();

                $allowed = $hasActiveAssignment
                    ? [AssetStatus::Assigned, AssetStatus::Damaged, AssetStatus::Retired]
                    : [AssetStatus::Available, AssetStatus::Damaged, AssetStatus::Retired];

                if (! in_array($dto->resolutionStatus, $allowed, true)) {
                    throw AssetDomainException::maintenanceResultIncompatibleWithCustody($dto->resolutionStatus->value);
                }

                if ($dto->resolutionStatus === AssetStatus::Retired && $hasActiveAssignment) {
                    $current = AssetAssignment::query()->forAsset($asset->id)->active()->lockForUpdate()->first();
                    if ($current !== null) {
                        $current->fill([
                            'ended_at' => now(),
                            'ended_by' => $dto->cancelledBy,
                            'end_reason' => "Cancelación de mantenimiento {$maintenance->maintenance_number}",
                        ]);
                        $current->save();
                    }
                }

                $asset->fill([
                    'status' => $dto->resolutionStatus->value,
                    'condition' => $dto->resolutionCondition->value,
                ]);

                if ($dto->resolutionStatus === AssetStatus::Retired) {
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
                    'performed_by' => $dto->cancelledBy,
                    'source_unit_id' => $asset->organizational_unit_id,
                    'destination_unit_id' => $asset->organizational_unit_id,
                    'source_location_id' => $asset->location_id,
                    'destination_location_id' => $asset->location_id,
                    'previous_status' => AssetStatus::InMaintenance->value,
                    'new_status' => $dto->resolutionStatus->value,
                    'previous_condition' => $previousCondition,
                    'new_condition' => $dto->resolutionCondition->value,
                    'reference_type' => 'maintenance',
                    'reference_id' => $maintenance->id,
                    'description' => "Cancelación de mantenimiento {$maintenance->maintenance_number} de {$asset->code}",
                    'metadata' => ['maintenance_number' => $maintenance->maintenance_number, 'cancelled' => true],
                ]);
            }

            $maintenance->fill([
                'status' => AssetMaintenanceStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancelled_by' => $dto->cancelledBy,
                'cancellation_reason' => $dto->cancellationReason,
            ]);

            if ($received) {
                $maintenance->fill([
                    'condition_at_close' => $dto->resolutionCondition->value,
                    'result_status' => $dto->resolutionStatus->value,
                ]);
            }

            $maintenance->save();

            return $maintenance->refresh();
        });

        event(new AssetMaintenanceCancelled(
            maintenanceId: (int) $maintenance->id,
            maintenanceNumber: (string) $maintenance->maintenance_number,
            assetId: (int) $maintenance->asset_id,
            performedBy: $dto->cancelledBy,
        ));

        return $maintenance;
    }
}
