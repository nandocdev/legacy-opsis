<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationDiscrepancyType: string
{
    case ScoreDivergence = 'score_divergence';
    case ResponseDivergence = 'response_divergence';
    case NaDivergence = 'na_divergence';
    case RedFlagDivergence = 'red_flag_divergence';
    case EvidenceDivergence = 'evidence_divergence';

    public function label(): string
    {
        return match ($this) {
            self::ScoreDivergence => 'Diferencia de puntuación',
            self::ResponseDivergence => 'Diferencia de respuesta',
            self::NaDivergence => 'Diferencia en No aplica',
            self::RedFlagDivergence => 'Diferencia en hallazgo crítico',
            self::EvidenceDivergence => 'Diferencia de evidencia',
        };
    }
}
