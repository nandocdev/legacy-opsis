<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\DTOs\CreateAssetTransferDTO;
use App\Modules\InventoryModule\Enums\AssetCustodianType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Enums\AssetTransferStatus;
use App\Modules\InventoryModule\Events\AssetTransferred;
use App\Modules\InventoryModule\Events\AssetTransferRequested;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetTransfer;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use Illuminate\Support\Facades\DB;

class CreateAssetTransferAction
{
    public function execute(CreateAssetTransferDTO $dto): AssetTransfer
    {
        $transfer = DB::transaction(function () use ($dto): AssetTransfer {
            $asset = Asset::query()->whereKey($dto->assetId)->lockForUpdate()->firstOrFail();

            $this->validateOriginCompatible($asset);
            $this->validateDestination($dto);
            $this->validateDocuments($dto->documentFileIds);

            if ($dto->reason === '') {
                throw new AssetDomainException('El motivo de la transferencia es obligatorio.');
            }

            if (AssetTransfer::query()->forAsset($asset->id)->open()->exists()) {
                throw AssetDomainException::openTransferExists($asset->code);
            }

            $determination = (new DetermineTransferApprovalRequirementAction)->execute(
                $asset,
                $dto->destinationUnitId,
                $dto->destinationCustodianType->value,
                $dto->destinationCustodianEmployeeId,
                $dto->destinationCustodianUnitId,
                $dto->destinationLocationId,
            );

            $transfer = AssetTransfer::query()->create([
                'transfer_number' => $this->nextNumber(),
                'asset_id' => $asset->id,
                'transfer_type' => $determination['transfer_type']->value,
                'status' => AssetTransferStatus::Pending->value,
                'origin_unit_id' => $asset->organizational_unit_id,
                'origin_location_id' => $asset->location_id,
                'origin_custodian_employee_id' => $asset->custodian_employee_id,
                'origin_custodian_unit_id' => $asset->custodian_unit_id,
                'origin_status' => $asset->status->value,
                'origin_condition' => $asset->condition->value,
                'destination_unit_id' => $dto->destinationUnitId,
                'destination_location_id' => $dto->destinationLocationId,
                'destination_custodian_employee_id' => $dto->destinationCustodianEmployeeId,
                'destination_custodian_unit_id' => $dto->destinationCustodianUnitId,
                'requires_approval' => $determination['requires_approval'],
                'reason' => $dto->reason,
                'observations' => $dto->observations,
                'document_file_ids' => $dto->documentFileIds,
                'requested_by' => $dto->requestedBy,
                'requested_at' => now(),
            ]);

            if (! $determination['requires_approval']) {
                (new ExecuteAssetTransferAction)->executeRow($transfer, $dto->requestedBy);
            }

            return $transfer->refresh();
        });

        event(new AssetTransferRequested(
            transferId: (int) $transfer->id,
            transferNumber: (string) $transfer->transfer_number,
            assetId: (int) $transfer->asset_id,
            transferType: $transfer->transfer_type->value,
            requiresApproval: (bool) $transfer->requires_approval,
            performedBy: $dto->requestedBy,
        ));

        if ($transfer->status === AssetTransferStatus::Executed) {
            event(new AssetTransferred(
                transferId: (int) $transfer->id,
                transferNumber: (string) $transfer->transfer_number,
                assetId: (int) $transfer->asset_id,
                destinationUnitId: (int) $transfer->destination_unit_id,
                destinationLocationId: (int) $transfer->destination_location_id,
                performedBy: $dto->requestedBy,
            ));
        }

        return $transfer;
    }

    private function validateOriginCompatible(Asset $asset): void
    {
        if (in_array($asset->status, [AssetStatus::Retired, AssetStatus::Lost, AssetStatus::InMaintenance], true)) {
            throw AssetDomainException::transferNotCompatible($asset->code, $asset->status->value);
        }
    }

    private function validateDestination(CreateAssetTransferDTO $dto): void
    {
        if (app(OrganizationalStructureQueryInterface::class)->getUnit($dto->destinationUnitId) === null) {
            throw AssetDomainException::unitNotFound($dto->destinationUnitId);
        }

        if (! DB::table('asset_locations')->where('id', $dto->destinationLocationId)->where('is_active', true)->exists()) {
            throw AssetDomainException::locationNotFound($dto->destinationLocationId);
        }

        $valid = ($dto->destinationCustodianType === AssetCustodianType::Employee && $dto->destinationCustodianEmployeeId !== null && $dto->destinationCustodianUnitId === null)
            || ($dto->destinationCustodianType === AssetCustodianType::OrganizationalUnit && $dto->destinationCustodianUnitId !== null && $dto->destinationCustodianEmployeeId === null);

        if (! $valid) {
            throw AssetDomainException::invalidCustodian();
        }

        if ($dto->destinationCustodianType === AssetCustodianType::Employee) {
            $exists = DB::table('employees')
                ->where('id', $dto->destinationCustodianEmployeeId)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->exists();
            if (! $exists) {
                throw AssetDomainException::employeeNotFound((int) $dto->destinationCustodianEmployeeId);
            }
        }

        if ($dto->destinationCustodianType === AssetCustodianType::OrganizationalUnit) {
            $exists = app(OrganizationalStructureQueryInterface::class)->getUnit($dto->destinationCustodianUnitId) !== null;
            if (! $exists) {
                throw AssetDomainException::unitNotFound((int) $dto->destinationCustodianUnitId);
            }
        }

        if (! DB::table('users')->where('id', $dto->requestedBy)->exists()) {
            throw AssetDomainException::userNotFound($dto->requestedBy);
        }
    }

    /** @param array<int>|null $fileIds */
    private function validateDocuments(?array $fileIds): void
    {
        if ($fileIds === null) {
            return;
        }

        foreach ($fileIds as $fileId) {
            if (! DB::table('files')->where('id', $fileId)->exists()) {
                throw AssetDomainException::documentNotFound($fileId);
            }
        }
    }

    private function nextNumber(): string
    {
        $last = AssetTransfer::query()->where('transfer_number', 'like', 'TRF-%')->orderByDesc('id')->value('transfer_number');

        $next = 1;
        if (is_string($last) && preg_match('/TRF-(\d+)/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return sprintf('TRF-%06d', $next);
    }
}
