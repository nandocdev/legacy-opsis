<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Actions\Concerns\GuardsAssetMaintenance;
use App\Modules\InventoryModule\DTOs\CreateAssetMaintenanceDTO;
use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Events\AssetMaintenanceRequested;
use App\Modules\InventoryModule\Events\AssetMaintenanceScheduled;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use Illuminate\Support\Facades\DB;

class CreateAssetMaintenanceAction
{
    use GuardsAssetMaintenance;

    public function execute(CreateAssetMaintenanceDTO $dto): AssetMaintenance
    {
        $maintenance = DB::transaction(function () use ($dto): AssetMaintenance {
            $asset = $this->lockAsset($dto->assetId);

            $this->assertEligibleForNewMaintenance($asset);
            $this->validateDocuments($dto->documentFileIds);

            if ($dto->problemDescription === '') {
                throw new AssetDomainException('La descripción del problema es obligatoria.');
            }

            if (! $this->userExists($dto->requestedBy)) {
                throw AssetDomainException::userNotFound($dto->requestedBy);
            }

            if ($dto->estimatedCost !== null && (! is_numeric($dto->estimatedCost) || (float) $dto->estimatedCost < 0)) {
                throw new AssetDomainException('El costo estimado debe ser un importe no negativo.');
            }

            $status = $dto->scheduledAt !== null
                ? AssetMaintenanceStatus::Scheduled
                : AssetMaintenanceStatus::Requested;

            return AssetMaintenance::query()->create([
                'maintenance_number' => $this->nextNumber(),
                'asset_id' => $asset->id,
                'maintenance_type' => $dto->maintenanceType->value,
                'status' => $status->value,
                'priority' => $dto->priority->value,
                'requested_by' => $dto->requestedBy,
                'requested_at' => now(),
                'scheduled_at' => $dto->scheduledAt,
                'scheduled_by' => $dto->scheduledAt !== null ? $dto->requestedBy : null,
                'problem_description' => $dto->problemDescription,
                'estimated_cost' => $dto->estimatedCost,
                'currency' => $dto->currency,
                'observations' => $dto->observations,
                'document_file_ids' => $dto->documentFileIds,
            ]);
        });

        event(new AssetMaintenanceRequested(
            maintenanceId: (int) $maintenance->id,
            maintenanceNumber: (string) $maintenance->maintenance_number,
            assetId: (int) $maintenance->asset_id,
            maintenanceType: $maintenance->maintenance_type->value,
            performedBy: $dto->requestedBy,
        ));

        if ($maintenance->status === AssetMaintenanceStatus::Scheduled) {
            event(new AssetMaintenanceScheduled(
                maintenanceId: (int) $maintenance->id,
                maintenanceNumber: (string) $maintenance->maintenance_number,
                assetId: (int) $maintenance->asset_id,
                performedBy: $dto->requestedBy,
            ));
        }

        return $maintenance;
    }

    private function nextNumber(): string
    {
        $last = AssetMaintenance::query()->where('maintenance_number', 'like', 'MNT-%')->orderByDesc('id')->value('maintenance_number');

        $next = 1;
        if (is_string($last) && preg_match('/MNT-(\d+)/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return sprintf('MNT-%06d', $next);
    }
}
