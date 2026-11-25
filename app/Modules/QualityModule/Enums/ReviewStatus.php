<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum ReviewStatus: string
{
    case None = 'none';
    case Requested = 'requested';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Sin revisión',
            self::Requested => 'Solicitada',
            self::InReview => 'En revisión',
            self::Approved => 'Aprobada',
            self::Rejected => 'Rechazada',
        };
    }
}
