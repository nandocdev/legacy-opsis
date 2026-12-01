<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class StartAssetAuditDTO
{
    public function __construct(
        public int $auditId,
        public int $startedBy,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            auditId: (int) $data['audit_id'],
            startedBy: (int) $data['started_by'],
        );
    }
}
