<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetDisposalMethod;
use App\Modules\InventoryModule\Enums\AssetDisposalReason;

readonly class UpdateAssetDisposalDTO
{
    public function __construct(
        public int $disposalId,
        public ?AssetDisposalReason $reason = null,
        public ?AssetDisposalMethod $method = null,
        public ?string $justification = null,
        public ?string $observations = null,
        public ?int $updatedBy = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $reason = ! isset($data['reason']) || $data['reason'] === null || $data['reason'] === ''
            ? null
            : ($data['reason'] instanceof AssetDisposalReason
                ? $data['reason']
                : AssetDisposalReason::from((string) $data['reason']));

        $method = ! isset($data['method']) || $data['method'] === null || $data['method'] === ''
            ? null
            : ($data['method'] instanceof AssetDisposalMethod
                ? $data['method']
                : AssetDisposalMethod::from((string) $data['method']));

        return new self(
            disposalId: (int) $data['disposal_id'],
            reason: $reason,
            method: $method,
            justification: isset($data['justification']) && $data['justification'] !== '' && $data['justification'] !== null ? trim((string) $data['justification']) : null,
            observations: isset($data['observations']) && $data['observations'] !== '' && $data['observations'] !== null ? (string) $data['observations'] : null,
            updatedBy: isset($data['updated_by']) && $data['updated_by'] !== '' && $data['updated_by'] !== null ? (int) $data['updated_by'] : null,
        );
    }
}
