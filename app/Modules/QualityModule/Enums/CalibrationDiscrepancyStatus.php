<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationDiscrepancyStatus: string
{
    case Open = 'open';
    case Discussed = 'discussed';
    case Resolved = 'resolved';
    case Unresolved = 'unresolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Abierta',
            self::Discussed => 'En discusión',
            self::Resolved => 'Resuelta',
            self::Unresolved => 'No resuelta',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Resolved, self::Unresolved], true);
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Open => in_array($target, [self::Discussed, self::Resolved, self::Unresolved], true),
            self::Discussed => in_array($target, [self::Resolved, self::Unresolved], true),
            self::Resolved, self::Unresolved => false,
        };
    }
}
