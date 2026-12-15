<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\InteractionSourceType;
use Spatie\LaravelData\Data;

final class CreateInteractionDTO extends Data
{
    public function __construct(
        public readonly InteractionSourceType $sourceType,
        public readonly int $agentEmployeeId,
        public readonly int $queueId,
        public readonly string $callStartedAt,
        public readonly int $callDurationSeconds = 0,
        public readonly ?int $callRecordId = null,
        public readonly ?string $manualInteractionId = null,
        public readonly ?int $fileId = null,
        public readonly ?int $clipDurationSeconds = null,
        public readonly ?string $clipChecksum = null,
        public readonly ?int $createdByUserId = null,
    ) {}
}
