<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetAuditResolutionStatus;

readonly class ResolveAssetAuditItemDTO
{
    public function __construct(
        public int $itemId,
        public AssetAuditResolutionStatus $resolutionStatus,
        public string $correctiveAction,
        public int $resolvedBy,
        public ?string $correctiveReferenceType = null,
        public ?int $correctiveReferenceId = null,
        public ?string $resolutionNotes = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $status = $data['resolution_status'] instanceof AssetAuditResolutionStatus
            ? $data['resolution_status']
            : AssetAuditResolutionStatus::from((string) ($data['resolution_status'] ?? ''));

        return new self(
            itemId: (int) $data['item_id'],
            resolutionStatus: $status,
            correctiveAction: trim((string) ($data['corrective_action'] ?? '')),
            resolvedBy: (int) $data['resolved_by'],
            correctiveReferenceType: isset($data['corrective_reference_type']) && $data['corrective_reference_type'] !== '' && $data['corrective_reference_type'] !== null ? (string) $data['corrective_reference_type'] : null,
            correctiveReferenceId: isset($data['corrective_reference_id']) && $data['corrective_reference_id'] !== null && $data['corrective_reference_id'] !== '' ? (int) $data['corrective_reference_id'] : null,
            resolutionNotes: isset($data['resolution_notes']) && $data['resolution_notes'] !== '' && $data['resolution_notes'] !== null ? (string) $data['resolution_notes'] : null,
        );
    }
}
