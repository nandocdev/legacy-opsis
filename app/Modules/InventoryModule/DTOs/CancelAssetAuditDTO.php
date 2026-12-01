<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class CancelAssetAuditDTO
{
    public function __construct(
        public int $auditId,
        public int $cancelledBy,
        public string $cancellationReason,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            auditId: (int) $data['audit_id'],
            cancelledBy: (int) $data['cancelled_by'],
            cancellationReason: trim((string) ($data['cancellation_reason'] ?? '')),
        );
    }
}
