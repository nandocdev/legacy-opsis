<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetAuditScope: string
{
    case All = 'all';
    case Unit = 'unit';
    case Location = 'location';
    case Selection = 'selection';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Todos los activos',
            self::Unit => 'Unidad organizativa',
            self::Location => 'Ubicación física',
            self::Selection => 'Selección explícita',
        };
    }
}
