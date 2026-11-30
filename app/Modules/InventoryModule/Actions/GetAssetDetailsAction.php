<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Models\Asset;

class GetAssetDetailsAction
{
    public function execute(Asset $asset): Asset
    {
        return $asset->load([
            'category',
            'brand',
            'location',
            'organizationalUnit',
            'custodianEmployee',
            'custodianUnit',
            'movements.performer',
        ]);
    }
}
