<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationAgreementStatus: string
{
    case Recorded = 'recorded';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Recorded => 'Registrado',
            self::Superseded => 'Reemplazado',
        };
    }
}
