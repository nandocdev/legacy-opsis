<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class ScheduleAssetMaintenanceDTO
{
    public function __construct(
        public int $maintenanceId,
        public string $scheduledAt,
        public int $scheduledBy,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            maintenanceId: (int) $data['maintenance_id'],
            scheduledAt: (string) $data['scheduled_at'],
            scheduledBy: (int) $data['scheduled_by'],
        );
    }
}
