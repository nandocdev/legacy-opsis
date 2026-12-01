<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class CancelAssetTransferDTO
{
    public function __construct(
        public int $transferId,
        public int $cancelledBy,
        public string $cancellationReason,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            transferId: (int) $data['transfer_id'],
            cancelledBy: (int) $data['cancelled_by'],
            cancellationReason: trim((string) ($data['cancellation_reason'] ?? '')),
        );
    }
}
