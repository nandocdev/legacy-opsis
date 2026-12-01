<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class StartAssetDisposalReviewDTO
{
    public function __construct(
        public int $disposalId,
        public int $reviewStartedBy,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            disposalId: (int) $data['disposal_id'],
            reviewStartedBy: (int) $data['review_started_by'],
        );
    }
}
