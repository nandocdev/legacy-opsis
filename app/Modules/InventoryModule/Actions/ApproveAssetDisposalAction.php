<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetDisposal;
use App\Modules\InventoryModule\DTOs\ApproveAssetDisposalDTO;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Events\AssetDisposalApproved;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Illuminate\Support\Facades\DB;

class ApproveAssetDisposalAction
{
    use GuardsAssetDisposal;

    public function execute(ApproveAssetDisposalDTO $dto): AssetDisposal
    {
        $disposal = DB::transaction(function () use ($dto): AssetDisposal {
            $disposal = $this->lockDisposal($dto->disposalId);

            $this->assertTransition($disposal, [AssetDisposalStatus::UnderReview], 'aprobar');

            if ($disposal->assessment_by === null) {
                throw AssetDomainException::disposalAssessmentRequired($disposal->disposal_number);
            }

            if ((int) $disposal->requested_by === $dto->approvedBy) {
                throw AssetDomainException::disposalSelfApprovalNotAllowed();
            }

            if (! $this->userExists($dto->approvedBy)) {
                throw AssetDomainException::userNotFound($dto->approvedBy);
            }

            $disposal->fill([
                'status' => AssetDisposalStatus::Approved->value,
                'approved_by' => $dto->approvedBy,
                'approved_at' => now(),
                'approval_comments' => $dto->approvalComments,
            ]);
            $disposal->save();

            return $disposal->refresh();
        });

        event(new AssetDisposalApproved(
            disposalId: (int) $disposal->id,
            disposalNumber: (string) $disposal->disposal_number,
            assetId: (int) $disposal->asset_id,
            performedBy: $dto->approvedBy,
        ));

        return $disposal;
    }
}
