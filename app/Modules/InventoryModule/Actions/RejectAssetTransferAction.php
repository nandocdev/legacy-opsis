<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\DTOs\RejectAssetTransferDTO;
use App\Modules\InventoryModule\Enums\AssetTransferStatus;
use App\Modules\InventoryModule\Events\AssetTransferRejected;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetTransfer;
use Illuminate\Support\Facades\DB;

class RejectAssetTransferAction
{
    public function execute(RejectAssetTransferDTO $dto): AssetTransfer
    {
        if ($dto->rejectionReason === '') {
            throw AssetDomainException::rejectionReasonRequired();
        }

        $transfer = DB::transaction(function () use ($dto): AssetTransfer {
            $transfer = AssetTransfer::query()->whereKey($dto->transferId)->lockForUpdate()->firstOrFail();

            if ($transfer->status !== AssetTransferStatus::Pending) {
                throw AssetDomainException::invalidTransferTransition(
                    $transfer->transfer_number,
                    $transfer->status->value,
                    'rechazar'
                );
            }

            if (! DB::table('users')->where('id', $dto->rejectedBy)->exists()) {
                throw AssetDomainException::userNotFound($dto->rejectedBy);
            }

            $transfer->fill([
                'status' => AssetTransferStatus::Rejected->value,
                'rejected_by' => $dto->rejectedBy,
                'rejected_at' => now(),
                'rejection_reason' => $dto->rejectionReason,
            ]);
            $transfer->save();

            return $transfer->refresh();
        });

        event(new AssetTransferRejected(
            transferId: (int) $transfer->id,
            transferNumber: (string) $transfer->transfer_number,
            assetId: (int) $transfer->asset_id,
            performedBy: $dto->rejectedBy,
        ));

        return $transfer;
    }
}
