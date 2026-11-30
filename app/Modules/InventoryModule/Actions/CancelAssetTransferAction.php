<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\DTOs\CancelAssetTransferDTO;
use App\Modules\InventoryModule\Enums\AssetTransferStatus;
use App\Modules\InventoryModule\Events\AssetTransferCancelled;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetTransfer;
use Illuminate\Support\Facades\DB;

class CancelAssetTransferAction
{
    public function execute(CancelAssetTransferDTO $dto): AssetTransfer
    {
        if ($dto->cancellationReason === '') {
            throw AssetDomainException::cancellationReasonRequired();
        }

        $transfer = DB::transaction(function () use ($dto): AssetTransfer {
            $transfer = AssetTransfer::query()->whereKey($dto->transferId)->lockForUpdate()->firstOrFail();

            if (! in_array($transfer->status, [AssetTransferStatus::Pending, AssetTransferStatus::Approved], true)) {
                throw AssetDomainException::invalidTransferTransition(
                    $transfer->transfer_number,
                    $transfer->status->value,
                    'cancelar'
                );
            }

            if (! DB::table('users')->where('id', $dto->cancelledBy)->exists()) {
                throw AssetDomainException::userNotFound($dto->cancelledBy);
            }

            $transfer->fill([
                'status' => AssetTransferStatus::Cancelled->value,
                'cancelled_by' => $dto->cancelledBy,
                'cancelled_at' => now(),
                'cancellation_reason' => $dto->cancellationReason,
            ]);
            $transfer->save();

            return $transfer->refresh();
        });

        event(new AssetTransferCancelled(
            transferId: (int) $transfer->id,
            transferNumber: (string) $transfer->transfer_number,
            assetId: (int) $transfer->asset_id,
            performedBy: $dto->cancelledBy,
        ));

        return $transfer;
    }
}
