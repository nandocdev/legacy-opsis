<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class DiagnoseAssetMaintenanceDTO
{
    public function __construct(
        public int $maintenanceId,
        public string $diagnosis,
        public int $diagnosedBy,
        public ?bool $isRepairable = null,
        public ?bool $requiresParts = null,
        public ?string $recommendations = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            maintenanceId: (int) $data['maintenance_id'],
            diagnosis: trim((string) ($data['diagnosis'] ?? '')),
            diagnosedBy: (int) $data['diagnosed_by'],
            isRepairable: array_key_exists('is_repairable', $data) && $data['is_repairable'] !== null ? (bool) $data['is_repairable'] : null,
            requiresParts: array_key_exists('requires_parts', $data) && $data['requires_parts'] !== null ? (bool) $data['requires_parts'] : null,
            recommendations: isset($data['recommendations']) && $data['recommendations'] !== '' && $data['recommendations'] !== null ? (string) $data['recommendations'] : null,
        );
    }
}
