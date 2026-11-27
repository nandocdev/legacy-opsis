<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs\Intelligence;

final readonly class TrendComparisonDTO
{
    /**
     * @param  array<int, string>  $limitations
     */
    public function __construct(
        public string $dimension,
        public int|string|null $entityId,
        public string $label,
        public ?float $currentAverage,
        public ?float $baselineAverage,
        public ?float $delta,
        public int $currentSampleSize,
        public int $baselineSampleSize,
        public bool $isComparable,
        public string $direction,
        public array $limitations = [],
    ) {}
}
