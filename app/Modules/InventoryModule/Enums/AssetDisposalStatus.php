<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetDisposalStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Executed = 'executed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::PendingReview => 'Pendiente de revisión',
            self::UnderReview => 'En evaluación',
            self::Approved => 'Aprobada',
            self::Rejected => 'Rechazada',
            self::Executed => 'Ejecutada',
            self::Cancelled => 'Cancelada',
        };
    }

    public function isTerminal(): bool
    {
        return $this === self::Executed || $this === self::Rejected || $this === self::Cancelled;
    }

    public function isActive(): bool
    {
        return ! in_array($this, [self::Executed, self::Rejected, self::Cancelled], true);
    }
}
