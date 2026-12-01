<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetDisposal;
use App\Modules\InventoryModule\DTOs\RejectAssetDisposalDTO;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Events\AssetDisposalRejected;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Illuminate\Support\Facades\DB;

class RejectAssetDisposalAction
{
    use GuardsAssetDisposal;

    public function execute(RejectAssetDisposalDTO $dto): AssetDisposal
    {
        if ($dto->rejectionReason === '') {
            throw AssetDomainException::disposalRejectionReasonRequired();
        }

        $disposal = DB::transaction(function () use ($dto): AssetDisposal {
            $disposal = $this->lockDisposal($dto->disposalId);

            $this->assertTransition($disposal, [AssetDisposalStatus::UnderReview], 'rechazar');

            if (! $this->userExists($dto->rejectedBy)) {
                throw AssetDomainException::userNotFound($dto->rejectedBy);
            }

            $disposal->fill([
                'status' => AssetDisposalStatus::Rejected->value,
                'rejected_by' => $dto->rejectedBy,
                'rejected_at' => now(),
                'rejection_reason' => $dto->rejectionReason,
            ]);
            $disposal->save();

            return $disposal->refresh();
        });

        event(new AssetDisposalRejected(
            disposalId: (int) $disposal->id,
            disposalNumber: (string) $disposal->disposal_number,
            assetId: (int) $disposal->asset_id,
            performedBy: $dto->rejectedBy,
        ));

        return $disposal;
    }
}
