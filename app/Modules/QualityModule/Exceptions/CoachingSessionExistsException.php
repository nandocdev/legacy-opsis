<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Exceptions;

use DomainException;

final class CoachingSessionExistsException extends DomainException
{
    public static function forEvaluation(string $evaluationId): self
    {
        return new self("La evaluación ya tiene una sesión de coaching activa ({$evaluationId}).");
    }
}
