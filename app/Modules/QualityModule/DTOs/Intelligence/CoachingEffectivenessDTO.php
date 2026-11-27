<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs\Intelligence;

final readonly class CoachingEffectivenessDTO
{
    /**
     * @param  array<int, string>  $limitations
     */
    public function __construct(
        public string $sessionId,
        public int $employeeId,
        public string $employeeName,
        public string $interventionDate,
        public ?float $preAverage,
        public ?float $postAverage,
        public ?float $delta,
        public int $preSampleSize,
        public int $postSampleSize,
        public bool $hasSufficientSample,
        public int $commitmentsTotal,
        public int $commitmentsCompleted,
        public bool $hasFormalVerification,
        public string $observedOutcome,
        public array $limitations = [],
    ) {}
}
