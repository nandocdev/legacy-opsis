<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions\Concerns;

use App\Modules\InventoryModule\Enums\AssetDisposalMethod;
use App\Modules\InventoryModule\Enums\AssetDisposalReason;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAuditItem;
use App\Modules\InventoryModule\Models\AssetDisposal;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use App\Modules\InventoryModule\Models\AssetTransfer;
use Illuminate\Support\Facades\DB;

trait GuardsAssetDisposal
{
    protected function lockDisposal(int $disposalId): AssetDisposal
    {
        return AssetDisposal::query()->whereKey($disposalId)->lockForUpdate()->firstOrFail();
    }

    protected function lockAsset(int $assetId): Asset
    {
        return Asset::query()->whereKey($assetId)->lockForUpdate()->firstOrFail();
    }

    /**
     * @param  array<AssetDisposalStatus>  $allowed
     */
    protected function assertTransition(AssetDisposal $disposal, array $allowed, string $action): void
    {
        if (! in_array($disposal->status, $allowed, true)) {
            throw AssetDomainException::invalidDisposalTransition(
                $disposal->disposal_number,
                $disposal->status->value,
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

    protected function validateMatrix(AssetDisposalReason $reason, AssetDisposalMethod $method): void
    {
        $allowed = match ($reason) {
            AssetDisposalReason::Lost, AssetDisposalReason::Stolen => [AssetDisposalMethod::NotApplicable],
            AssetDisposalReason::Destroyed => [
                AssetDisposalMethod::NotApplicable,
                AssetDisposalMethod::Destruction,
                AssetDisposalMethod::Scrapping,
                AssetDisposalMethod::Recycling,
            ],
            default => AssetDisposalMethod::cases(),
        };

        if (! in_array($method, $allowed, true)) {
            throw AssetDomainException::disposalMatrixViolation($reason->value, $method->value);
        }
    }

    protected function validateJustification(AssetDisposalReason $reason, string $justification): void
    {
        $min = $reason === AssetDisposalReason::Other ? 20 : 10;

        if (mb_strlen(trim($justification)) < $min) {
            throw AssetDomainException::disposalJustificationRequired();
        }
    }

    protected function assertEligibleForNewDisposal(Asset $asset): void
    {
        if ($asset->status === AssetStatus::Retired) {
            throw AssetDomainException::disposalNotEligible($asset->code, 'el activo ya está retirado');
        }

        if (AssetDisposal::query()->forAsset((int) $asset->id)->open()->exists()) {
            throw AssetDomainException::openDisposalExists($asset->code);
        }

        if (AssetTransfer::query()->forAsset((int) $asset->id)->open()->exists()) {
            throw AssetDomainException::openTransferExists($asset->code);
        }

        if (AssetMaintenance::query()->forAsset((int) $asset->id)->open()->exists()) {
            throw AssetDomainException::activeMaintenanceExists($asset->code);
        }
    }

    protected function validateSourceReferences(?int $maintenanceId, ?int $findingId): void
    {
        if ($maintenanceId !== null && ! AssetMaintenance::query()->whereKey($maintenanceId)->exists()) {
            throw AssetDomainException::disposalSourceNotFound('maintenance', $maintenanceId);
        }

        if ($findingId !== null && ! AssetAuditItem::query()->whereKey($findingId)->exists()) {
            throw AssetDomainException::disposalSourceNotFound('finding', $findingId);
        }
    }
}
