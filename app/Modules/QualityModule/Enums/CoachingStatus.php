<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CoachingStatus: string
{
    case Pending = 'pending';
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case FollowUpPending = 'follow_up_pending';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de programación',
            self::Scheduled => 'Programado',
            self::Completed => 'Realizado',
            self::FollowUpPending => 'Seguimiento pendiente',
            self::Closed => 'Cerrado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Closed, self::Cancelled], true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Pending, self::Scheduled], true);
    }

    public function canTransitionTo(self $target): bool
    {
        $allowed = match ($this) {
            self::Pending => [self::Scheduled, self::Completed, self::Cancelled],
            self::Scheduled => [self::Completed, self::Cancelled],
            self::Completed => [self::FollowUpPending, self::Closed],
            self::FollowUpPending => [self::Closed],
            self::Closed, self::Cancelled => [],
        };

        return in_array($target, $allowed, true);
    }
}
