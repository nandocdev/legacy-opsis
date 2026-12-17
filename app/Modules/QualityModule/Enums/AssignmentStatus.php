<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum AssignmentStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Completed => 'Completado',
            self::Cancelled => 'Cancelado',
        };
    }
}
