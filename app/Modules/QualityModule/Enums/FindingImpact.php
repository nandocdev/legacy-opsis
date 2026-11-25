<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum FindingImpact: string
{
    case Penalty = 'penalty';
    case Cap = 'cap';
    case FlagOnly = 'flag_only';
    case RequiresReview = 'requires_review';

    public function label(): string
    {
        return match ($this) {
            self::Penalty => 'Resta puntos',
            self::Cap => 'Limita el score',
            self::FlagOnly => 'Solo alerta',
            self::RequiresReview => 'Requiere revisión',
        };
    }
}
