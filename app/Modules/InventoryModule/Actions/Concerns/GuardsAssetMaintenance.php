<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions\Concerns;

use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\InventoryModule\Models\AssetDisposal;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use App\Modules\InventoryModule\Models\AssetTransfer;
use Illuminate\Support\Facades\DB;

trait GuardsAssetMaintenance
{
    protected function lockAsset(int $assetId): Asset
    {
        return Asset::query()->whereKey($assetId)->lockForUpdate()->firstOrFail();
    }

    protected function assertEligibleForNewMaintenance(Asset $asset, ?int $excludeMaintenanceId = null): void
    {
        if (in_array($asset->status, [AssetStatus::Retired, AssetStatus::Lost], true)) {
            throw AssetDomainException::assetNotEligibleForMaintenance($asset->code, $asset->status->value);
        }

        $openMaintenance = AssetMaintenance::query()->forAsset((int) $asset->id)->open();

        if ($excludeMaintenanceId !== null) {
            $openMaintenance->where('id', '!=', $excludeMaintenanceId);
        }

        if ($openMaintenance->exists()) {
            throw AssetDomainException::activeMaintenanceExists($asset->code);
        }

        if (AssetTransfer::query()->forAsset((int) $asset->id)->open()->exists()) {
            throw AssetDomainException::openTransferExists($asset->code);
        }

        if (AssetDisposal::query()->forAsset((int) $asset->id)->open()->exists()) {
            throw AssetDomainException::openDisposalExists($asset->code);
        }
    }

    /**
     * @param  array<AssetMaintenanceStatus>  $allowed
     */
    protected function assertTransition(AssetMaintenance $maintenance, array $allowed, string $action): void
    {
        if (! in_array($maintenance->status, $allowed, true)) {
            throw AssetDomainException::invalidMaintenanceTransition(
                $maintenance->maintenance_number,
                $maintenance->status->value,
                $action
            );
        }
    }

    protected function userExists(int $userId): bool
    {
        return DB::table('users')->where('id', $userId)->exists();
    }

    /** @param array<int>|null $fileIds */
    protected function validateDocuments(?array $fileIds): void
    {
        if ($fileIds === null) {
            return;
        }

        foreach ($fileIds as $fileId) {
            if (! DB::table('files')->where('id', $fileId)->exists()) {
                throw AssetDomainException::documentNotFound($fileId);
            }
        }
    }

    protected function hasActiveAssignment(int $assetId): bool
    {
        return AssetAssignment::query()->forAsset($assetId)->active()->exists();
    }
}
