<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;

final readonly class SamplingResolution
{
    public function __construct(
        public int $queueId,
        public ?QueueConfiguration $configuration,
        public ?SamplingTarget $target,
        public ?SamplingStrategy $strategy,
        public bool $isValid,
        public bool $isSupported,
        public bool $isContradictory,
        public string $reason,
        public string $periodStart,
        public string $periodEnd,
        public int $targetCount = 0,
        public ?int $targetPerAgent = null,
        public ?int $targetTotal = null,
    ) {}
}
