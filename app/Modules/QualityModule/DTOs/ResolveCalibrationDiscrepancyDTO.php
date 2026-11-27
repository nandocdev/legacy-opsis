<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\CalibrationOutcome;

final readonly class ResolveCalibrationDiscrepancyDTO
{
    public function __construct(
        public CalibrationOutcome $outcome,
        public string $resolution,
        public string $justification,
    ) {}
}
