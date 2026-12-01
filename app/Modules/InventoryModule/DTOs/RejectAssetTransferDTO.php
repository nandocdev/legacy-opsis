<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class RejectAssetTransferDTO
{
    public function __construct(
        public int $transferId,
        public int $rejectedBy,
        public string $rejectionReason,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            transferId: (int) $data['transfer_id'],
            rejectedBy: (int) $data['rejected_by'],
            rejectionReason: trim((string) ($data['rejection_reason'] ?? '')),
        );
    }
}
