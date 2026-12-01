<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetMaintenance;
use App\Modules\InventoryModule\DTOs\ScheduleAssetMaintenanceDTO;
use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Events\AssetMaintenanceScheduled;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use Illuminate\Support\Facades\DB;

class ScheduleAssetMaintenanceAction
{
    use GuardsAssetMaintenance;

    public function execute(ScheduleAssetMaintenanceDTO $dto): AssetMaintenance
    {
        $maintenance = DB::transaction(function () use ($dto): AssetMaintenance {
            $maintenance = AssetMaintenance::query()->whereKey($dto->maintenanceId)->lockForUpdate()->firstOrFail();

            $this->assertTransition($maintenance, [AssetMaintenanceStatus::Requested], 'programar');

            if (! $this->userExists($dto->scheduledBy)) {
                throw AssetDomainException::userNotFound($dto->scheduledBy);
            }

            $maintenance->fill([
                'status' => AssetMaintenanceStatus::Scheduled->value,
                'scheduled_at' => $dto->scheduledAt,
                'scheduled_by' => $dto->scheduledBy,
            ]);
            $maintenance->save();

            return $maintenance->refresh();
        });

        event(new AssetMaintenanceScheduled(
            maintenanceId: (int) $maintenance->id,
            maintenanceNumber: (string) $maintenance->maintenance_number,
            assetId: (int) $maintenance->asset_id,
            performedBy: $dto->scheduledBy,
        ));

        return $maintenance;
    }
}
