<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationStatus: string
{
    case None = 'none';
    case Pending = 'pending';
    case InCalibration = 'in_calibration';
    case Agreed = 'agreed';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Sin calibración',
            self::Pending => 'Pendiente',
            self::InCalibration => 'En calibración',
            self::Agreed => 'Acordada',
        };
    }
}
