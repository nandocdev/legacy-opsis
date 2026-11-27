<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\EvaluationAnswer;
use InvalidArgumentException;

final readonly class CriterionScoreInput
{
    public function __construct(
        public int $weight,
        public EvaluationAnswer $answer,
        public int $sectionWeight = 1,
    ) {
        if ($this->sectionWeight < 1) {
            throw new InvalidArgumentException('El peso de la sección debe ser mayor que cero.');
        }
    }
}
