<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Exceptions;

use DomainException;

final class EvaluationAlreadyExistsException extends DomainException
{
    public static function forCallRecord(int $callRecordId): self
    {
        return new self("La interacción #{$callRecordId} ya tiene una evaluación activa.");
    }
}
