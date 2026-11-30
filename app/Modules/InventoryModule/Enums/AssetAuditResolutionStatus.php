<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetAuditResolutionStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Abierta',
            self::Resolved => 'Resuelta',
            self::Dismissed => 'Desestimada',
        };
    }
}
