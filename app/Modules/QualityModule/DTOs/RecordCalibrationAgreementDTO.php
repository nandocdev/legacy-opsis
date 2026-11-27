<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\CalibrationOutcome;
use App\Modules\QualityModule\Enums\EvaluationAnswer;

final readonly class RecordCalibrationAgreementDTO
{
    /**
     * @param  array<int, string>  $discrepancyIds
     */
    public function __construct(
        public CalibrationOutcome $outcome,
        public string $interpretation,
        public string $justification,
        public ?string $criteriaVersionId = null,
        public ?string $formSectionId = null,
        public ?EvaluationAnswer $agreedAnswer = null,
        public ?string $evidence = null,
        public ?string $observations = null,
        public array $discrepancyIds = [],
    ) {}
}
