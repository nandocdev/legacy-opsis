<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class RejectAssetDisposalDTO
{
    public function __construct(
        public int $disposalId,
        public int $rejectedBy,
        public string $rejectionReason,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            disposalId: (int) $data['disposal_id'],
            rejectedBy: (int) $data['rejected_by'],
            rejectionReason: trim((string) ($data['rejection_reason'] ?? '')),
        );
    }
}
