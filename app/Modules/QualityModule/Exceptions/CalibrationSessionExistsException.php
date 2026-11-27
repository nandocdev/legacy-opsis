<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Exceptions;

use DomainException;

final class CalibrationSessionExistsException extends DomainException
{
    public static function forEvaluation(string $evaluationId): self
    {
        return new self("La evaluación ya tiene una calibración activa ({$evaluationId}).");
    }
}
