<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class CompleteAssetAuditDTO
{
    public function __construct(
        public int $auditId,
        public int $completedBy,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            auditId: (int) $data['audit_id'],
            completedBy: (int) $data['completed_by'],
        );
    }
}
