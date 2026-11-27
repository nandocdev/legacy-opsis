<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationOutcome: string
{
    case Consensus = 'consensus';
    case FacilitatorDecision = 'facilitator_decision';
    case NoConsensus = 'no_consensus';
    case FollowUpRequired = 'follow_up_required';

    public function label(): string
    {
        return match ($this) {
            self::Consensus => 'Consenso',
            self::FacilitatorDecision => 'Decisión del facilitador',
            self::NoConsensus => 'Sin consenso',
            self::FollowUpRequired => 'Requiere seguimiento',
        };
    }
}
