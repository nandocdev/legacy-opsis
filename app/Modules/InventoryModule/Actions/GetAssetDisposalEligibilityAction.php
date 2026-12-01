<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetDisposal;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use App\Modules\InventoryModule\Models\AssetTransfer;

class GetAssetDisposalEligibilityAction
{
    /**
     * @return array{eligible: bool, issues: array<int, string>}
     */
    public function execute(int $assetId): array
    {
        $asset = Asset::query()->find($assetId);

        if ($asset === null) {
            return ['eligible' => false, 'issues' => ['El activo no existe.']];
        }

        $issues = [];

        if ($asset->status === AssetStatus::Retired) {
            $issues[] = 'El activo ya está retirado.';
        }

        if (AssetDisposal::query()->forAsset($asset->id)->open()->exists()) {
            $issues[] = 'El activo tiene una disposición activa en proceso.';
        }

        if (AssetTransfer::query()->forAsset($asset->id)->open()->exists()) {
            $issues[] = 'El activo tiene una transferencia pendiente o aprobada.';
        }

        if (AssetMaintenance::query()->forAsset($asset->id)->open()->exists()) {
            $issues[] = 'El activo tiene un mantenimiento abierto; ciérrelo antes de solicitar la baja.';
        }

        return ['eligible' => $issues === [], 'issues' => $issues];
    }
}
