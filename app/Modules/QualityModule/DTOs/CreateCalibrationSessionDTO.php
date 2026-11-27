<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\CalibrationType;
use Spatie\LaravelData\Data;

final class CreateCalibrationSessionDTO extends Data
{
    /**
     * @param  array<int, array{user_id: int, role: string, notes?: string|null}>  $participants
     */
    public function __construct(
        public readonly string $source_evaluation_id,
        public readonly int $facilitator_id,
        public readonly int $created_by,
        public readonly string $title,
        public readonly CalibrationType $type = CalibrationType::Internal,
        public readonly ?string $description = null,
        public readonly ?string $objective = null,
        public readonly ?string $scheduled_at = null,
        public readonly int $score_threshold = 10,
        public readonly array $participants = [],
    ) {}
}
