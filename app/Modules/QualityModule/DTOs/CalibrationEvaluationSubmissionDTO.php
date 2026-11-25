<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Models\Evaluation;

final readonly class CalibrationEvaluationSubmissionDTO
{
    /**
     * @param  array{ready: bool, required: int, submitted: int, pending: int, invalid: array<int, string>}  $readiness
     */
    public function __construct(
        public Evaluation $evaluation,
        public array $readiness,
    ) {}
}
