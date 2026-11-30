<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Connect;

readonly class CallQueueSummaryDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $csqId,
        public bool $isActive,
        public bool $isQualityEvaluable,
        public ?int $channelId,
    ) {}
}
