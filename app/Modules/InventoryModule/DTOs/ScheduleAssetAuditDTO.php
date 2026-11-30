<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class ScheduleAssetAuditDTO
{
    public function __construct(
        public int $auditId,
        public string $scheduledAt,
        public int $scheduledBy,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            auditId: (int) $data['audit_id'],
            scheduledAt: (string) $data['scheduled_at'],
            scheduledBy: (int) $data['scheduled_by'],
        );
    }
}
