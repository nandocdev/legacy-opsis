<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\EvaluationAnswer;

final readonly class CriterionScoreInput
{
    public function __construct(
        public int $weight,
        public EvaluationAnswer $answer,
    ) {}
}
