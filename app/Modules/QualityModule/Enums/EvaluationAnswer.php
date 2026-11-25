<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum EvaluationAnswer: string
{
    case Cumple = 'cumple';
    case Parcial = 'parcial';
    case NoCumple = 'no_cumple';
    case NoAplica = 'no_aplica';

    public function label(): string
    {
        return match ($this) {
            self::Cumple => 'Cumple',
            self::Parcial => 'Parcial',
            self::NoCumple => 'No cumple',
            self::NoAplica => 'No aplica',
        };
    }

    public function isApplicable(): bool
    {
        return $this !== self::NoAplica;
    }

    /**
     * @return string[]
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Factor de crédito sobre el peso del criterio.
     */
    public function factor(): float
    {
        return match ($this) {
            self::Cumple => 1.0,
            self::Parcial => (float) config('quality.scoring.partial_credit_percentage', 50) / 100,
            self::NoCumple => 0.0,
            self::NoAplica => 0.0,
        };
    }
}
