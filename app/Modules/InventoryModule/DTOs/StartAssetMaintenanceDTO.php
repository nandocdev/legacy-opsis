<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class StartAssetMaintenanceDTO
{
    public function __construct(
        public int $maintenanceId,
        public int $startedBy,
        public ?int $technicianUserId = null,
        public ?string $providerName = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            maintenanceId: (int) $data['maintenance_id'],
            startedBy: (int) $data['started_by'],
            technicianUserId: isset($data['technician_user_id']) && $data['technician_user_id'] !== null && $data['technician_user_id'] !== ''
                ? (int) $data['technician_user_id']
                : null,
            providerName: isset($data['provider_name']) && $data['provider_name'] !== '' && $data['provider_name'] !== null
                ? trim((string) $data['provider_name'])
                : null,
        );
    }
}
