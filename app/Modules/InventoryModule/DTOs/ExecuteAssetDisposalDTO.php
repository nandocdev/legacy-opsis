<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class ExecuteAssetDisposalDTO
{
    public function __construct(
        public int $disposalId,
        public int $executedBy,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            disposalId: (int) $data['disposal_id'],
            executedBy: (int) $data['executed_by'],
        );
    }
}
