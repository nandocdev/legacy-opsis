<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Observers;

use App\Modules\InventoryModule\Models\AssetAssignment;
use RuntimeException;

class AssetAssignmentObserver
{
    public function deleting(AssetAssignment $assignment): bool
    {
        throw new RuntimeException('No se puede eliminar el historial de custodia.');
    }
}
