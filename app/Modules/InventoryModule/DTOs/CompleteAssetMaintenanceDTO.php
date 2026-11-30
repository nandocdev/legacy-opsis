<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Enums\AssetMaintenanceResult;

readonly class CompleteAssetMaintenanceDTO
{
    public function __construct(
        public int $maintenanceId,
        public string $workPerformed,
        public AssetMaintenanceResult $result,
        public AssetCondition $conditionAtCompletion,
        public int $completedBy,
        public ?string $sparePartsUsed = null,
        public ?string $laborCost = null,
        public ?string $materialsCost = null,
        public ?string $externalCost = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $result = $data['result'] instanceof AssetMaintenanceResult
            ? $data['result']
            : AssetMaintenanceResult::from((string) ($data['result'] ?? ''));

        $condition = $data['condition_at_completion'] instanceof AssetCondition
            ? $data['condition_at_completion']
            : AssetCondition::from((string) ($data['condition_at_completion'] ?? ''));

        $cost = static fn (string $key): ?string => isset($data[$key]) && $data[$key] !== '' && $data[$key] !== null ? (string) $data[$key] : null;

        return new self(
            maintenanceId: (int) $data['maintenance_id'],
            workPerformed: trim((string) ($data['work_performed'] ?? '')),
            result: $result,
            conditionAtCompletion: $condition,
            completedBy: (int) $data['completed_by'],
            sparePartsUsed: isset($data['spare_parts_used']) && $data['spare_parts_used'] !== '' && $data['spare_parts_used'] !== null ? (string) $data['spare_parts_used'] : null,
            laborCost: $cost('labor_cost'),
            materialsCost: $cost('materials_cost'),
            externalCost: $cost('external_cost'),
        );
    }
}
