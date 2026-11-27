<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationSessionStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Reviewing = 'reviewing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Scheduled => 'Programada',
            self::InProgress => 'En ejecución',
            self::Reviewing => 'En revisión',
            self::Completed => 'Completada',
            self::Cancelled => 'Cancelada',
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Completed, self::Cancelled], true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Scheduled], true);
    }

    public function canTransitionTo(self $target): bool
    {
        $allowed = match ($this) {
            self::Draft => [self::Scheduled, self::Cancelled],
            self::Scheduled => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Reviewing, self::Cancelled],
            self::Reviewing => [self::Completed, self::InProgress, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };

        return in_array($target, $allowed, true);
    }
}
