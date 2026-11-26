<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\CalibrationRecommendationPriority;
use App\Modules\QualityModule\Enums\CalibrationRecommendationStatus;

final readonly class UpdateCalibrationRecommendationDTO
{
    public function __construct(
        public CalibrationRecommendationStatus $status,
        public CalibrationRecommendationPriority $priority,
        public ?int $followUpUserId = null,
        public ?string $followUpAt = null,
        public ?string $observations = null,
    ) {}
}
