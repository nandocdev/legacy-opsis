<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetStatus: string
{
    case Available = 'available';
    case Assigned = 'assigned';
    case InMaintenance = 'in_maintenance';
    case Damaged = 'damaged';
    case Lost = 'lost';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Assigned => 'Asignado',
            self::InMaintenance => 'En mantenimiento',
            self::Damaged => 'Dañado',
            self::Lost => 'Extraviado',
            self::Retired => 'Baja',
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

    public function isAssignable(): bool
    {
        return $this === self::Available;
    }
}
