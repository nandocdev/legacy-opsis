<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationParticipantStatus: string
{
    case Assigned = 'assigned';
    case Submitted = 'submitted';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Assigned => 'Asignado',
            self::Submitted => 'Entregado',
            self::Withdrawn => 'Retirado',
        };
    }

    public function isActive(): bool
    {
        return $this !== self::Withdrawn;
    }

    public function canTransitionTo(self $target): bool
    {
        $allowed = match ($this) {
            self::Assigned => [self::Submitted, self::Withdrawn],
            self::Submitted, self::Withdrawn => [],
        };

        return in_array($target, $allowed, true);
    }
}
