<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetDisposal;
use App\Modules\InventoryModule\DTOs\AssessAssetDisposalDTO;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Events\AssetDisposalAssessed;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Illuminate\Support\Facades\DB;

class AssessAssetDisposalAction
{
    use GuardsAssetDisposal;

    public function execute(AssessAssetDisposalDTO $dto): AssetDisposal
    {
        $disposal = DB::transaction(function () use ($dto): AssetDisposal {
            $disposal = $this->lockDisposal($dto->disposalId);

            $this->assertTransition($disposal, [AssetDisposalStatus::UnderReview], 'evaluar');

            if ($dto->assessmentNotes === '' || ! in_array($dto->assessmentRecommendation, ['proceed', 'reject'], true)) {
                throw new AssetDomainException('La evaluación exige notas y una recomendación válida (proceed o reject).');
            }

            if (! $this->userExists($dto->assessedBy)) {
                throw AssetDomainException::userNotFound($dto->assessedBy);
            }

            $disposal->fill([
                'assessment_by' => $dto->assessedBy,
                'assessment_at' => now(),
                'assessment_notes' => $dto->assessmentNotes,
                'assessment_recommendation' => $dto->assessmentRecommendation,
            ]);
            $disposal->save();

            return $disposal->refresh();
        });

        event(new AssetDisposalAssessed(
            disposalId: (int) $disposal->id,
            disposalNumber: (string) $disposal->disposal_number,
            assetId: (int) $disposal->asset_id,
            performedBy: $dto->assessedBy,
        ));

        return $disposal;
    }
}
