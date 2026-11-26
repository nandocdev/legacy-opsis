<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationRecommendationStatus: string
{
    case Open = 'open';
    case InReview = 'in_review';
    case Addressed = 'addressed';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Abierta',
            self::InReview => 'En revisión',
            self::Addressed => 'Atendida',
            self::Dismissed => 'Descartada',
        };
    }
}
