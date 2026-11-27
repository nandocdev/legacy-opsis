<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum SamplingStrategy: string
{
    case Manual = 'manual';
    case Random = 'random';
    case Stratified = 'stratified';
    case RiskBased = 'risk_based';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Random => 'Aleatorio',
            self::Stratified => 'Estratificado',
            self::RiskBased => 'Por riesgo',
        };
    }

    public function isSupported(): bool
    {
        return match ($this) {
            self::Manual, self::Random => true,
            self::Stratified, self::RiskBased => false,
        };
    }
}
