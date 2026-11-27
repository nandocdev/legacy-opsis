<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs\Intelligence;

final readonly class ComparabilityAssessmentDTO
{
    /**
     * @param  array<int, string>  $currentFormVersionIds
     * @param  array<int, string>  $baselineFormVersionIds
     * @param  array<int, string>  $limitations
     */
    public function __construct(
        public bool $isComparable,
        public int $currentSampleSize,
        public int $baselineSampleSize,
        public int $minSampleSize,
        public array $currentFormVersionIds,
        public array $baselineFormVersionIds,
        public bool $formsCompatible,
        public array $limitations,
    ) {}
}
