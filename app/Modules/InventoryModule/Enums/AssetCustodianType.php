<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetCustodianType: string
{
    case Employee = 'employee';
    case OrganizationalUnit = 'organizational_unit';

    public function label(): string
    {
        return match ($this) {
            self::Employee => 'Empleado',
            self::OrganizationalUnit => 'Unidad organizativa',
        };
    }
}
