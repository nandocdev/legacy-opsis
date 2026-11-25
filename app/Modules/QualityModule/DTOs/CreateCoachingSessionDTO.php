<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use Spatie\LaravelData\Data;

final class CreateCoachingSessionDTO extends Data
{
    /**
     * @param  array<int, string>  $evaluationScoreIds
     * @param  array<int, string>  $redFlagIds
     */
    public function __construct(
        public readonly string $evaluation_id,
        public readonly int $owner_id,
        public readonly int $created_by,
        public readonly ?string $scheduled_at = null,
        public readonly ?string $follow_up_at = null,
        public readonly ?string $strengths = null,
        public readonly ?string $opportunities = null,
        public readonly ?string $supervisor_notes = null,
        public readonly ?string $agreements = null,
        public readonly array $evaluationScoreIds = [],
        public readonly array $redFlagIds = [],
    ) {}
}
