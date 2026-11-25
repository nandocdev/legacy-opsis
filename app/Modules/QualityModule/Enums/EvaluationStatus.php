<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum EvaluationStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::InProgress => 'En curso',
            self::Completed => 'Completada',
            self::Voided => 'Anulada',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::InProgress, self::Completed], true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Pending, self::InProgress], true);
    }
}
