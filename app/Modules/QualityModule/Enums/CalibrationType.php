<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationType: string
{
    case Internal = 'internal';
    case Operational = 'operational';
    case Criteria = 'criteria';
    case RedFlag = 'red_flag';

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Interna',
            self::Operational => 'Operativa',
            self::Criteria => 'De criterios',
            self::RedFlag => 'De hallazgos críticos',
        };
    }
}
