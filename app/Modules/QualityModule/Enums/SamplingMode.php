<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum SamplingMode: string
{
    case Acd = 'acd';
    case Mixed = 'mixed';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Acd => 'ACD',
            self::Mixed => 'Mixto (ACD + clip)',
            self::Manual => 'Manual (declarativo)',
        };
    }
}
