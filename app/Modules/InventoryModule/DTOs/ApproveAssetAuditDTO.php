<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class ApproveAssetAuditDTO
{
    public function __construct(
        public int $auditId,
        public int $approvedBy,
        public ?string $approvalComments = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            auditId: (int) $data['audit_id'],
            approvedBy: (int) $data['approved_by'],
            approvalComments: isset($data['approval_comments']) && $data['approval_comments'] !== '' && $data['approval_comments'] !== null ? (string) $data['approval_comments'] : null,
        );
    }
}
