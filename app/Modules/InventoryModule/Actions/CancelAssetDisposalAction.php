<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetDisposal;
use App\Modules\InventoryModule\DTOs\CancelAssetDisposalDTO;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Events\AssetDisposalCancelled;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Illuminate\Support\Facades\DB;

class CancelAssetDisposalAction
{
    use GuardsAssetDisposal;

    public function execute(CancelAssetDisposalDTO $dto): AssetDisposal
    {
        if ($dto->cancellationReason === '') {
            throw AssetDomainException::disposalCancellationReasonRequired();
        }

        $disposal = DB::transaction(function () use ($dto): AssetDisposal {
            $disposal = $this->lockDisposal($dto->disposalId);

            $this->assertTransition($disposal, [
                AssetDisposalStatus::Draft,
                AssetDisposalStatus::PendingReview,
                AssetDisposalStatus::UnderReview,
                AssetDisposalStatus::Approved,
            ], 'cancelar');

            if (! $this->userExists($dto->cancelledBy)) {
                throw AssetDomainException::userNotFound($dto->cancelledBy);
            }

            $disposal->fill([
                'status' => AssetDisposalStatus::Cancelled->value,
                'cancelled_by' => $dto->cancelledBy,
                'cancelled_at' => now(),
                'cancellation_reason' => $dto->cancellationReason,
            ]);
            $disposal->save();

            return $disposal->refresh();
        });

        event(new AssetDisposalCancelled(
            disposalId: (int) $disposal->id,
            disposalNumber: (string) $disposal->disposal_number,
            assetId: (int) $disposal->asset_id,
            performedBy: $dto->cancelledBy,
        ));

        return $disposal;
    }
}
