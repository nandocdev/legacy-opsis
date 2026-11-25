<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum FeedbackStatus: string
{
    case None = 'none';
    case Pending = 'pending';
    case Scheduled = 'scheduled';
    case Delivered = 'delivered';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Sin feedback',
            self::Pending => 'Pendiente',
            self::Scheduled => 'Programado',
            self::Delivered => 'Entregado',
            self::Closed => 'Cerrado',
        };
    }
}
