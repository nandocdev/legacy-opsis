<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Models\AssetDisposal;

class GetAssetDisposalDetailsAction
{
    public function execute(AssetDisposal $disposal): AssetDisposal
    {
        return $disposal->load(['asset']);
    }

    public function find(int $id): ?object
    {
        return (new SearchAssetDisposalsAction)->find($id);
    }
}
