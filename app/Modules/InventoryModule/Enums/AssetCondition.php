<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetCondition: string
{
    case New = 'new';
    case Good = 'good';
    case Fair = 'fair';
    case Poor = 'poor';
    case Unserviceable = 'unserviceable';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nuevo',
            self::Good => 'Bueno',
            self::Fair => 'Regular',
            self::Poor => 'Malo',
            self::Unserviceable => 'Irrecuperable',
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
