<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Models\AssetTransfer;

class GetAssetTransferDetailsAction
{
    public function execute(AssetTransfer $transfer): AssetTransfer
    {
        return $transfer->load(['asset']);
    }

    public function find(int $id): ?object
    {
        return (new SearchAssetTransfersAction)->find($id);
    }
}
