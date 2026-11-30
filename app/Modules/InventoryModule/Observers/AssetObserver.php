<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Observers;

use App\Modules\InventoryModule\Models\Asset;
use RuntimeException;

class AssetObserver
{
    public function deleting(Asset $asset): bool
    {
        if ($asset->movements()->exists()) {
            throw new RuntimeException('No se puede eliminar un bien con historial patrimonial.');
        }

        return true;
    }
}
