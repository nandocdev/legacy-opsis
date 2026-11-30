<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Enums;

enum AssetMaintenanceStatus: string
{
    case Requested = 'requested';
    case Scheduled = 'scheduled';
    case Received = 'received';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Solicitado',
            self::Scheduled => 'Programado',
            self::Received => 'Recibido',
            self::InProgress => 'En ejecución',
            self::Completed => 'Completado',
            self::Closed => 'Cerrado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function isTerminal(): bool
    {
        return $this === self::Closed || $this === self::Cancelled;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
