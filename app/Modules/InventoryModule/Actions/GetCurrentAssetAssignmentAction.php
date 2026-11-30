<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Models\AssetAssignment;

class GetCurrentAssetAssignmentAction
{
    public function execute(int $assetId): ?AssetAssignment
    {
        return AssetAssignment::query()
            ->forAsset($assetId)
            ->active()
            ->with('asset')
            ->first();
    }
}
