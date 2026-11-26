<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationDiscussionEntryType: string
{
    case Comment = 'comment';
    case Position = 'position';
    case Evidence = 'evidence';
    case Decision = 'decision';
    case StatusChange = 'status_change';

    public function label(): string
    {
        return match ($this) {
            self::Comment => 'Comentario',
            self::Position => 'Postura',
            self::Evidence => 'Evidencia',
            self::Decision => 'Decisión',
            self::StatusChange => 'Cambio de estado',
        };
    }
}
