<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetDisposal;
use App\Modules\InventoryModule\DTOs\StartAssetDisposalReviewDTO;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Events\AssetDisposalReviewStarted;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Illuminate\Support\Facades\DB;

class StartAssetDisposalReviewAction
{
    use GuardsAssetDisposal;

    public function execute(StartAssetDisposalReviewDTO $dto): AssetDisposal
    {
        $disposal = DB::transaction(function () use ($dto): AssetDisposal {
            $disposal = $this->lockDisposal($dto->disposalId);

            $this->assertTransition($disposal, [AssetDisposalStatus::PendingReview], 'iniciar evaluación');

            if (! $this->userExists($dto->reviewStartedBy)) {
                throw AssetDomainException::userNotFound($dto->reviewStartedBy);
            }

            $disposal->fill([
                'status' => AssetDisposalStatus::UnderReview->value,
                'review_started_by' => $dto->reviewStartedBy,
                'review_started_at' => now(),
            ]);
            $disposal->save();

            return $disposal->refresh();
        });

        event(new AssetDisposalReviewStarted(
            disposalId: (int) $disposal->id,
            disposalNumber: (string) $disposal->disposal_number,
            assetId: (int) $disposal->asset_id,
            performedBy: $dto->reviewStartedBy,
        ));

        return $disposal;
    }
}
