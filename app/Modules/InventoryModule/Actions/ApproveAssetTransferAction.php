<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\DTOs\ApproveAssetTransferDTO;
use App\Modules\InventoryModule\Enums\AssetTransferStatus;
use App\Modules\InventoryModule\Events\AssetTransferApproved;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetTransfer;
use Illuminate\Support\Facades\DB;

class ApproveAssetTransferAction
{
    public function execute(ApproveAssetTransferDTO $dto): AssetTransfer
    {
        $transfer = DB::transaction(function () use ($dto): AssetTransfer {
            $transfer = AssetTransfer::query()->whereKey($dto->transferId)->lockForUpdate()->firstOrFail();

            if ($transfer->status !== AssetTransferStatus::Pending || ! $transfer->requires_approval) {
                throw AssetDomainException::invalidTransferTransition(
                    $transfer->transfer_number,
                    $transfer->status->value,
                    'aprobar'
                );
            }

            if ((int) $transfer->requested_by === $dto->approvedBy) {
                throw AssetDomainException::selfApprovalNotAllowed();
            }

            if (! DB::table('users')->where('id', $dto->approvedBy)->exists()) {
                throw AssetDomainException::userNotFound($dto->approvedBy);
            }

            $asset = Asset::query()->whereKey($transfer->asset_id)->lockForUpdate()->firstOrFail();
            $this->assertOriginFresh($transfer, $asset);

            $transfer->fill([
                'status' => AssetTransferStatus::Approved->value,
                'approved_by' => $dto->approvedBy,
                'approved_at' => now(),
                'approval_comments' => $dto->approvalComments,
            ]);
            $transfer->save();

            return $transfer->refresh();
        });

        event(new AssetTransferApproved(
            transferId: (int) $transfer->id,
            transferNumber: (string) $transfer->transfer_number,
            assetId: (int) $transfer->asset_id,
            performedBy: $dto->approvedBy,
        ));

        return $transfer;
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
}
