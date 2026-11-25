<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

final readonly class ScoringResult
{
    public function __construct(
        public int $scoreBase,
        public int $scoreFinal,
        public int $maxScoreApplicable,
        public int $penaltyApplied,
        public bool $requiresReview,
    ) {}
}
