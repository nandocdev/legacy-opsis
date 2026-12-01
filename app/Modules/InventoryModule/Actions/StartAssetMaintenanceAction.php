<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetMaintenance;
use App\Modules\InventoryModule\DTOs\StartAssetMaintenanceDTO;
use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Events\AssetMaintenanceStarted;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use Illuminate\Support\Facades\DB;

class StartAssetMaintenanceAction
{
    use GuardsAssetMaintenance;

    public function execute(StartAssetMaintenanceDTO $dto): AssetMaintenance
    {
        $maintenance = DB::transaction(function () use ($dto): AssetMaintenance {
            $maintenance = AssetMaintenance::query()->whereKey($dto->maintenanceId)->lockForUpdate()->firstOrFail();

            $this->assertTransition($maintenance, [AssetMaintenanceStatus::Received], 'iniciar');

            if ($dto->technicianUserId === null && $dto->providerName === null) {
                throw new AssetDomainException('El inicio de la intervención exige un técnico responsable o un proveedor.');
            }

            if ($dto->technicianUserId !== null && ! $this->userExists($dto->technicianUserId)) {
                throw AssetDomainException::userNotFound($dto->technicianUserId);
            }

            if (! $this->userExists($dto->startedBy)) {
                throw AssetDomainException::userNotFound($dto->startedBy);
            }

            $maintenance->fill([
                'status' => AssetMaintenanceStatus::InProgress->value,
                'started_at' => now(),
                'started_by' => $dto->startedBy,
                'technician_user_id' => $dto->technicianUserId ?? $maintenance->technician_user_id,
                'provider_name' => $dto->providerName ?? $maintenance->provider_name,
            ]);
            $maintenance->save();

            return $maintenance->refresh();
        });

        event(new AssetMaintenanceStarted(
            maintenanceId: (int) $maintenance->id,
            maintenanceNumber: (string) $maintenance->maintenance_number,
            assetId: (int) $maintenance->asset_id,
            performedBy: $dto->startedBy,
        ));

        return $maintenance;
    }
}
