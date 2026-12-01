<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\DTOs\ExecuteAssetTransferDTO;
use App\Modules\InventoryModule\Enums\AssetMovementType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Enums\AssetTransferStatus;
use App\Modules\InventoryModule\Events\AssetTransferred;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\InventoryModule\Models\AssetTransfer;
use Illuminate\Support\Facades\DB;

class ExecuteAssetTransferAction
{
    public function execute(ExecuteAssetTransferDTO $dto): AssetTransfer
    {
        $transfer = DB::transaction(function () use ($dto): AssetTransfer {
            $transfer = AssetTransfer::query()->whereKey($dto->transferId)->lockForUpdate()->firstOrFail();

            if ($transfer->status !== AssetTransferStatus::Approved) {
                throw AssetDomainException::invalidTransferTransition(
                    $transfer->transfer_number,
                    $transfer->status->value,
                    'ejecutar'
                );
            }

            return $this->executeRow($transfer, $dto->executedBy);
        });

        event(new AssetTransferred(
            transferId: (int) $transfer->id,
            transferNumber: (string) $transfer->transfer_number,
            assetId: (int) $transfer->asset_id,
            destinationUnitId: (int) $transfer->destination_unit_id,
            destinationLocationId: (int) $transfer->destination_location_id,
            performedBy: (int) $transfer->executed_by,
        ));

        return $transfer;
    }

    public function executeRow(AssetTransfer $transfer, int $executor): AssetTransfer
    {
        $asset = Asset::query()->whereKey($transfer->asset_id)->lockForUpdate()->firstOrFail();

        $this->validateOriginCompatible($asset);
        $this->assertOriginFresh($transfer, $asset);

        $previousUnitId = $asset->organizational_unit_id;
        $previousLocationId = $asset->location_id;
        $previousStatus = $asset->status->value;
        $previousCondition = $asset->condition->value;

        $current = AssetAssignment::query()->forAsset($asset->id)->active()->lockForUpdate()->first();
        if ($current !== null) {
            $current->fill([
                'ended_at' => now(),
                'ended_by' => $executor,
                'end_reason' => "Transferencia {$transfer->transfer_number}",
            ]);
            $current->save();
        }

        $assignment = AssetAssignment::query()->create([
            'asset_id' => $asset->id,
            'custodian_employee_id' => $transfer->destination_custodian_employee_id,
            'custodian_unit_id' => $transfer->destination_custodian_unit_id,
            'organizational_unit_id' => $transfer->destination_unit_id,
            'location_id' => $transfer->destination_location_id,
            'assigned_at' => now(),
            'assigned_by' => $executor,
            'condition_at_assignment' => $previousCondition,
            'observations' => "Transferencia {$transfer->transfer_number}",
        ]);

        $asset->fill([
            'custodian_type' => $this->destinationCustodianType($transfer),
            'custodian_employee_id' => $transfer->destination_custodian_employee_id,
            'custodian_unit_id' => $transfer->destination_custodian_unit_id,
            'organizational_unit_id' => $transfer->destination_unit_id,
            'location_id' => $transfer->destination_location_id,
            'status' => AssetStatus::Assigned->value,
        ]);
        $asset->save();

        $asset->movements()->create([
            'movement_type' => AssetMovementType::Transferred->value,
            'occurred_at' => now(),
            'performed_by' => $executor,
            'source_unit_id' => $previousUnitId,
            'destination_unit_id' => $transfer->destination_unit_id,
            'source_location_id' => $previousLocationId,
            'destination_location_id' => $transfer->destination_location_id,
            'previous_status' => $previousStatus,
            'new_status' => AssetStatus::Assigned->value,
            'previous_condition' => $previousCondition,
            'new_condition' => $previousCondition,
            'reference_type' => 'transfer',
            'reference_id' => $transfer->id,
            'description' => "Transferencia {$transfer->transfer_number} de {$asset->code}",
            'metadata' => $transfer->document_file_ids !== null
                ? ['documents' => $transfer->document_file_ids, 'transfer_number' => $transfer->transfer_number]
                : ['transfer_number' => $transfer->transfer_number],
        ]);

        $transfer->fill([
            'status' => AssetTransferStatus::Executed->value,
            'executed_by' => $executor,
            'executed_at' => now(),
            'condition_at_transfer' => $previousCondition,
        ]);
        $transfer->save();

        return $transfer->refresh();
    }

    private function validateOriginCompatible(Asset $asset): void
    {
        if (in_array($asset->status, [AssetStatus::Retired, AssetStatus::Lost, AssetStatus::InMaintenance], true)) {
            throw AssetDomainException::transferNotCompatible($asset->code, $asset->status->value);
        }
    }

    private function assertOriginFresh(AssetTransfer $transfer, Asset $asset): void
    {
        $fresh = (int) $transfer->origin_unit_id === (int) $asset->organizational_unit_id
            && (int) $transfer->origin_location_id === (int) $asset->location_id
            && (int) $transfer->origin_custodian_employee_id === (int) $asset->custodian_employee_id
            && (int) $transfer->origin_custodian_unit_id === (int) $asset->custodian_unit_id
            && $transfer->origin_status === $asset->status->value;

        if (! $fresh) {
            throw AssetDomainException::staleTransferOrigin($transfer->transfer_number);
        }
    }

    private function destinationCustodianType(AssetTransfer $transfer): string
    {
        return $transfer->destination_custodian_employee_id !== null ? 'employee' : 'organizational_unit';
    }
}
