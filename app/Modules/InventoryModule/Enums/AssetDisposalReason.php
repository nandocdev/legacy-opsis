<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetDisposalReason: string
{
    case Irreparable = 'irreparable';
    case Obsolete = 'obsolete';
    case Surplus = 'surplus';
    case Lost = 'lost';
    case Stolen = 'stolen';
    case Destroyed = 'destroyed';
    case Damaged = 'damaged';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Irreparable => 'Irreparable',
            self::Obsolete => 'Obsoleto',
            self::Surplus => 'Excedente',
            self::Lost => 'Extraviado',
            self::Stolen => 'Sustraído',
            self::Destroyed => 'Destruido',
            self::Damaged => 'Dañado',
            self::Other => 'Otro motivo',
        };
    }
}
