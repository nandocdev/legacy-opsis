<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetDisposal;
use App\Modules\InventoryModule\DTOs\UpdateAssetDisposalDTO;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Illuminate\Support\Facades\DB;

class UpdateAssetDisposalAction
{
    use GuardsAssetDisposal;

    public function execute(UpdateAssetDisposalDTO $dto): AssetDisposal
    {
        return DB::transaction(function () use ($dto): AssetDisposal {
            $disposal = $this->lockDisposal($dto->disposalId);

            $this->assertTransition($disposal, [AssetDisposalStatus::Draft], 'actualizar');

            $reason = $dto->reason ?? $disposal->reason;
            $method = $dto->method ?? $disposal->method;

            if ($dto->reason !== null || $dto->method !== null) {
                $this->validateMatrix($reason, $method);
            }

            if ($dto->justification !== null) {
                $this->validateJustification($reason, $dto->justification);
            }

            $payload = [];
            if ($dto->reason !== null) {
                $payload['reason'] = $dto->reason->value;
            }
            if ($dto->method !== null) {
                $payload['method'] = $dto->method->value;
            }
            if ($dto->justification !== null) {
                $payload['justification'] = $dto->justification;
            }
            if ($dto->observations !== null) {
                $payload['observations'] = $dto->observations;
            }

            if ($payload !== []) {
                $disposal->fill($payload);
                $disposal->save();
            }

            return $disposal->refresh();
        });
    }
}
