<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetLocationType: string
{
    case Site = 'site';
    case Building = 'building';
    case Floor = 'floor';
    case Office = 'office';
    case Room = 'room';
    case Warehouse = 'warehouse';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Site => 'Sede',
            self::Building => 'Edificio',
            self::Floor => 'Piso',
            self::Office => 'Oficina',
            self::Room => 'Sala',
            self::Warehouse => 'Almacén',
            self::Other => 'Otro',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
