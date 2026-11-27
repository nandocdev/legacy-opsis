<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs\Intelligence;

final readonly class ImprovementOpportunityDTO
{
    /**
     * @param  array<int, string>  $limitations
     * @param  array<int, string>  $evidenceEvaluationIds
     */
    public function __construct(
        public string $id,
        public string $area,
        public string $priority,
        public string $title,
        public string $observation,
        public string $evidenceSummary,
        public string $interpretation,
        public string $recommendation,
        public array $limitations,
        public array $evidenceEvaluationIds,
    ) {}
}
