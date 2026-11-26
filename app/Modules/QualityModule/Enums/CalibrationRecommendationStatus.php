<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationRecommendationStatus: string
{
    case Open = 'open';
    case InReview = 'in_review';
    case Addressed = 'addressed';
    case Dismissed = 'dismissed';
    case Deferred = 'deferred';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Pendiente',
            self::InReview => 'En revisión',
            self::Addressed => 'Implementada',
            self::Dismissed => 'Rechazada',
            self::Deferred => 'Diferida',
        };
    }

    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return match ($this) {
            self::Open => in_array($target, [
                self::InReview,
                self::Addressed,
                self::Dismissed,
                self::Deferred,
            ], true),
            self::InReview => in_array($target, [
                self::Open,
                self::Addressed,
                self::Dismissed,
                self::Deferred,
            ], true),
            self::Deferred => in_array($target, [
                self::Open,
                self::InReview,
                self::Addressed,
                self::Dismissed,
            ], true),
            self::Addressed, self::Dismissed => false,
        };
    }
}
