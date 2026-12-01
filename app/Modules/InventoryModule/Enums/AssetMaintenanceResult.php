<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetMaintenanceResult: string
{
    case RepairedOperational = 'repaired_operational';
    case RepairedRestricted = 'repaired_restricted';
    case Irreparable = 'irreparable';
    case RequiresFollowup = 'requires_followup';

    public function label(): string
    {
        return match ($this) {
            self::RepairedOperational => 'Reparado y operativo',
            self::RepairedRestricted => 'Reparado con restricciones',
            self::Irreparable => 'No reparable',
            self::RequiresFollowup => 'Requiere nueva intervención',
        };
    }
}
