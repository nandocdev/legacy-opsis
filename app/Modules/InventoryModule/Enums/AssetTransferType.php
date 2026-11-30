<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetTransferType: string
{
    case UnitChange = 'unit_change';
    case CustodianChange = 'custodian_change';
    case LocationChange = 'location_change';

    public function label(): string
    {
        return match ($this) {
            self::UnitChange => 'Cambio de unidad',
            self::CustodianChange => 'Cambio de custodio',
            self::LocationChange => 'Cambio de ubicación',
        };
    }
}
