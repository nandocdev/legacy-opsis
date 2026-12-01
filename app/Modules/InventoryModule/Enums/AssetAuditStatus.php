<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetAuditStatus: string
{
    case Draft = 'draft';
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Planned => 'Planificada',
            self::InProgress => 'En ejecución',
            self::UnderReview => 'En revisión',
            self::Approved => 'Aprobada',
            self::Closed => 'Cerrada',
            self::Cancelled => 'Cancelada',
        };
    }

    public function isTerminal(): bool
    {
        return $this === self::Closed || $this === self::Cancelled;
    }

    public function allowsFieldwork(): bool
    {
        return $this === self::InProgress || $this === self::UnderReview;
    }
}
