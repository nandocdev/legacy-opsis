<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Exceptions;

use DomainException;

final class CalibrationComparisonNotAvailableException extends DomainException
{
    public static function forStatus(string $status): self
    {
        return new self("La comparación no está disponible para una sesión en estado {$status}.");
    }

    public static function forReadiness(): self
    {
        return new self('La calibración aún no tiene todas las evaluaciones requeridas.');
    }

    public static function forInvalidData(string $reason): self
    {
        return new self("No se puede construir la comparación: {$reason}");
    }
}
