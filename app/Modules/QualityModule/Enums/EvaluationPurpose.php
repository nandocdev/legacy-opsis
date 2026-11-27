<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum EvaluationPurpose: string
{
    case Operational = 'operational';
    case Calibration = 'calibration';

    public function label(): string
    {
        return match ($this) {
            self::Operational => 'Operativa',
            self::Calibration => 'Calibración',
        };
    }

    public function isOperational(): bool
    {
        return $this === self::Operational;
    }

    public function isCalibration(): bool
    {
        return $this === self::Calibration;
    }
}
