<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetMaintenance;
use App\Modules\InventoryModule\DTOs\CompleteAssetMaintenanceDTO;
use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Events\AssetMaintenanceCompleted;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use Illuminate\Support\Facades\DB;

class CompleteAssetMaintenanceAction
{
    use GuardsAssetMaintenance;

    public function execute(CompleteAssetMaintenanceDTO $dto): AssetMaintenance
    {
        $maintenance = DB::transaction(function () use ($dto): AssetMaintenance {
            $maintenance = AssetMaintenance::query()->whereKey($dto->maintenanceId)->lockForUpdate()->firstOrFail();

            $this->assertTransition($maintenance, [AssetMaintenanceStatus::InProgress], 'completar');

            if ($maintenance->diagnosis === null || trim($maintenance->diagnosis) === '') {
                throw AssetDomainException::maintenanceDiagnosisRequired($maintenance->maintenance_number);
            }

            if ($dto->workPerformed === '') {
                throw new AssetDomainException('El trabajo realizado es obligatorio para completar la intervención.');
            }

            foreach (['labor_cost' => $dto->laborCost, 'materials_cost' => $dto->materialsCost, 'external_cost' => $dto->externalCost] as $field => $value) {
                if ($value !== null && (! is_numeric($value) || (float) $value < 0)) {
                    throw new AssetDomainException("El costo {$field} debe ser un importe no negativo.");
                }
            }

            if (! $this->userExists($dto->completedBy)) {
                throw AssetDomainException::userNotFound($dto->completedBy);
            }

            $maintenance->fill([
                'status' => AssetMaintenanceStatus::Completed->value,
                'completed_at' => now(),
                'completed_by' => $dto->completedBy,
                'work_performed' => $dto->workPerformed,
                'spare_parts_used' => $dto->sparePartsUsed,
                'result' => $dto->result->value,
                'condition_at_completion' => $dto->conditionAtCompletion->value,
                'labor_cost' => $dto->laborCost,
                'materials_cost' => $dto->materialsCost,
                'external_cost' => $dto->externalCost,
            ]);
            $maintenance->save();

            return $maintenance->refresh();
        });

        event(new AssetMaintenanceCompleted(
            maintenanceId: (int) $maintenance->id,
            maintenanceNumber: (string) $maintenance->maintenance_number,
            assetId: (int) $maintenance->asset_id,
            performedBy: $dto->completedBy,
        ));

        return $maintenance;
    }
}
