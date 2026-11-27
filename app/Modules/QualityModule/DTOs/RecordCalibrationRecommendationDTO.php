<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\CalibrationRecommendationPriority;
use App\Modules\QualityModule\Enums\CalibrationRecommendationStatus;
use App\Modules\QualityModule\Enums\CalibrationRecommendationType;

final readonly class RecordCalibrationRecommendationDTO
{
    /**
     * @param  array<int, string>  $discrepancyIds
     */
    public function __construct(
        public CalibrationRecommendationType $type,
        public string $title,
        public string $description,
        public CalibrationRecommendationPriority $priority,
        public CalibrationRecommendationStatus $status = CalibrationRecommendationStatus::Open,
        public ?string $reason = null,
        public ?string $criteriaVersionId = null,
        public ?int $followUpUserId = null,
        public ?string $followUpAt = null,
        public ?string $observations = null,
        public array $discrepancyIds = [],
    ) {}
}
