<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetDisposalMethod: string
{
    case Recycling = 'recycling';
    case Donation = 'donation';
    case Sale = 'sale';
    case Destruction = 'destruction';
    case ReturnToSupplier = 'return_to_supplier';
    case Scrapping = 'scrapping';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Recycling => 'Reciclaje',
            self::Donation => 'Donación',
            self::Sale => 'Venta',
            self::Destruction => 'Destrucción',
            self::ReturnToSupplier => 'Devolución al proveedor',
            self::Scrapping => 'Desmantelamiento',
            self::NotApplicable => 'No aplica',
        };
    }
}
