<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetMaintenance;
use App\Modules\InventoryModule\DTOs\DiagnoseAssetMaintenanceDTO;
use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use Illuminate\Support\Facades\DB;

class DiagnoseAssetMaintenanceAction
{
    use GuardsAssetMaintenance;

    public function execute(DiagnoseAssetMaintenanceDTO $dto): AssetMaintenance
    {
        return DB::transaction(function () use ($dto): AssetMaintenance {
            $maintenance = AssetMaintenance::query()->whereKey($dto->maintenanceId)->lockForUpdate()->firstOrFail();

            $this->assertTransition($maintenance, [AssetMaintenanceStatus::Received, AssetMaintenanceStatus::InProgress], 'diagnosticar');

            if ($dto->diagnosis === '') {
                throw new AssetDomainException('El diagnóstico técnico es obligatorio.');
            }

            if (! $this->userExists($dto->diagnosedBy)) {
                throw AssetDomainException::userNotFound($dto->diagnosedBy);
            }

            $maintenance->fill([
                'diagnosis' => $dto->diagnosis,
                'is_repairable' => $dto->isRepairable,
                'requires_parts' => $dto->requiresParts,
                'recommendations' => $dto->recommendations,
            ]);
            $maintenance->save();

            return $maintenance->refresh();
        });
    }
}
