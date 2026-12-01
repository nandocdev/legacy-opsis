<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Observers;

use App\Modules\InventoryModule\Models\AssetTransfer;
use RuntimeException;

class AssetTransferObserver
{
    public function deleting(AssetTransfer $transfer): bool
    {
        throw new RuntimeException('No se puede eliminar el historial de transferencias.');
    }
}
