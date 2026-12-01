<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Observers;

use App\Modules\InventoryModule\Models\AssetDisposal;
use RuntimeException;

class AssetDisposalObserver
{
    public function deleting(AssetDisposal $disposal): bool
    {
        throw new RuntimeException('No se puede eliminar el historial de disposiciones patrimoniales.');
    }
}
