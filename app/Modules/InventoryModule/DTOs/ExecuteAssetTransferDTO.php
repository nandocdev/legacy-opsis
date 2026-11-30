<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class ExecuteAssetTransferDTO
{
    public function __construct(
        public int $transferId,
        public int $executedBy,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            transferId: (int) $data['transfer_id'],
            executedBy: (int) $data['executed_by'],
        );
    }
}
