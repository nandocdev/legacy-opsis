<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetDisposal;
use App\Modules\InventoryModule\DTOs\SubmitAssetDisposalDTO;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Events\AssetDisposalSubmitted;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Illuminate\Support\Facades\DB;

class SubmitAssetDisposalAction
{
    use GuardsAssetDisposal;

    public function execute(SubmitAssetDisposalDTO $dto): AssetDisposal
    {
        $disposal = DB::transaction(function () use ($dto): AssetDisposal {
            $disposal = $this->lockDisposal($dto->disposalId);

            $this->assertTransition($disposal, [AssetDisposalStatus::Draft], 'presentar');

            if (! $this->userExists($dto->submittedBy)) {
                throw AssetDomainException::userNotFound($dto->submittedBy);
            }

            $this->validateMatrix($disposal->reason, $disposal->method);
            $this->validateJustification($disposal->reason, $disposal->justification);

            $disposal->fill([
                'status' => AssetDisposalStatus::PendingReview->value,
                'submitted_by' => $dto->submittedBy,
                'submitted_at' => now(),
            ]);
            $disposal->save();

            return $disposal->refresh();
        });

        event(new AssetDisposalSubmitted(
            disposalId: (int) $disposal->id,
            disposalNumber: (string) $disposal->disposal_number,
            assetId: (int) $disposal->asset_id,
            performedBy: $dto->submittedBy,
        ));

        return $disposal;
    }
}
