<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum ImprovementPlanStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Active => 'Activo',
            self::Completed => 'Completado',
            self::Failed => 'No logrado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Draft, self::Active], true);
    }

    public function canTransitionTo(self $target): bool
    {
        $allowed = match ($this) {
            self::Draft => [self::Active, self::Cancelled],
            self::Active => [self::Completed, self::Failed, self::Cancelled],
            self::Completed, self::Failed, self::Cancelled => [],
        };

        return in_array($target, $allowed, true);
    }
}
