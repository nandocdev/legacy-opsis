<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs\Intelligence;

final readonly class RecurringPatternDTO
{
    /**
     * @param  array<int, string>  $limitations
     * @param  array<int, string>  $evidenceEvaluationIds
     */
    public function __construct(
        public string $patternType,
        public int|string|null $entityId,
        public string $label,
        public int $occurrences,
        public int $denominator,
        public float $rate,
        public int $affectedAgents,
        public bool $meetsMinSample,
        public array $limitations = [],
        public array $evidenceEvaluationIds = [],
    ) {}
}
