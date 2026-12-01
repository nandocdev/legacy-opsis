<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetAssetMaintenanceHistoryAction
{
    public function forAsset(int $assetId, int $perPage = 10): LengthAwarePaginator
    {
        return (new SearchAssetMaintenancesAction)->execute(['asset_id' => $assetId], $perPage);
    }

    public function find(int $id): ?object
    {
        return (new SearchAssetMaintenancesAction)->find($id);
    }
}
