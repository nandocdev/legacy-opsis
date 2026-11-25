<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum ImprovementVerificationResult: string
{
    case Improved = 'improved';
    case NotImproved = 'not_improved';
    case Inconclusive = 'inconclusive';

    public function label(): string
    {
        return match ($this) {
            self::Improved => 'Mejora verificada',
            self::NotImproved => 'Sin mejora',
            self::Inconclusive => 'Inconcluso',
        };
    }
}
