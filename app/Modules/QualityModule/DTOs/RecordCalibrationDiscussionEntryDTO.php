<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\CalibrationDiscussionEntryType;

final readonly class RecordCalibrationDiscussionEntryDTO
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public CalibrationDiscussionEntryType $entryType,
        public string $body,
        public ?string $participantId = null,
        public array $metadata = [],
    ) {}
}
