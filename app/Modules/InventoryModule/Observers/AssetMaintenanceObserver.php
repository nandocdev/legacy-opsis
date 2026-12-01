<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Observers;

use App\Modules\InventoryModule\Models\AssetMaintenance;
use RuntimeException;

class AssetMaintenanceObserver
{
    public function deleting(AssetMaintenance $maintenance): bool
    {
        throw new RuntimeException('No se puede eliminar el historial de mantenimiento.');
    }
}
