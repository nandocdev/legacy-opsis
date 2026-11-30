<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Observers;

use App\Modules\InventoryModule\Models\AssetAudit;
use App\Modules\InventoryModule\Models\AssetAuditItem;
use RuntimeException;

class AssetAuditObserver
{
    public function deleting(AssetAudit|AssetAuditItem $model): bool
    {
        throw new RuntimeException('No se puede eliminar el historial de auditorías patrimoniales.');
    }
}
