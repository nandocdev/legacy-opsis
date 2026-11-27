<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationStance: string
{
    case Accepts = 'accepts';
    case Disagrees = 'disagrees';
    case Abstains = 'abstains';

    public function label(): string
    {
        return match ($this) {
            self::Accepts => 'Acepta',
            self::Disagrees => 'En desacuerdo',
            self::Abstains => 'Se abstiene',
        };
    }
}
