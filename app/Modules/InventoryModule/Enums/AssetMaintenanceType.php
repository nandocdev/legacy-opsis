<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetMaintenanceType: string
{
    case Preventive = 'preventive';
    case Corrective = 'corrective';

    public function label(): string
    {
        return match ($this) {
            self::Preventive => 'Preventivo',
            self::Corrective => 'Correctivo',
        };
    }
}
