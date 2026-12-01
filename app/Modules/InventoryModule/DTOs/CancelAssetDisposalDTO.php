<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class CancelAssetDisposalDTO
{
    public function __construct(
        public int $disposalId,
        public int $cancelledBy,
        public string $cancellationReason,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            disposalId: (int) $data['disposal_id'],
            cancelledBy: (int) $data['cancelled_by'],
            cancellationReason: trim((string) ($data['cancellation_reason'] ?? '')),
        );
    }
}
