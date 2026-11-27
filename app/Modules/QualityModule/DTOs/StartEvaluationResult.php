<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Models\Evaluation;

final readonly class StartEvaluationResult
{
    public function __construct(
        public Evaluation $evaluation,
        public bool $reused = false,
    ) {}
}
