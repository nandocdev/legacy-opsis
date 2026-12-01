<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class ApproveAssetDisposalDTO
{
    public function __construct(
        public int $disposalId,
        public int $approvedBy,
        public ?string $approvalComments = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            disposalId: (int) $data['disposal_id'],
            approvedBy: (int) $data['approved_by'],
            approvalComments: isset($data['approval_comments']) && $data['approval_comments'] !== '' && $data['approval_comments'] !== null ? (string) $data['approval_comments'] : null,
        );
    }
}
