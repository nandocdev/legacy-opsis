<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationParticipantRole: string
{
    case Facilitator = 'facilitator';
    case Evaluator = 'evaluator';
    case Coordinator = 'coordinator';
    case Supervisor = 'supervisor';
    case Observer = 'observer';

    public function label(): string
    {
        return match ($this) {
            self::Facilitator => 'Facilitador',
            self::Evaluator => 'Evaluador',
            self::Coordinator => 'Coordinador',
            self::Supervisor => 'Supervisor',
            self::Observer => 'Observador',
        };
    }

    public function canEvaluate(): bool
    {
        return in_array($this, [self::Facilitator, self::Evaluator], true);
    }
}
