<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

use App\Modules\InventoryModule\Enums\AssetCondition;

readonly class VerifyAssetAuditItemDTO
{
    /**
     * @param  array<int>|null  $documentFileIds
     */
    public function __construct(
        public int $itemId,
        public int $verifiedBy,
        public bool $notFound = false,
        public bool $requiresReview = false,
        public ?string $observedCode = null,
        public ?string $observedSerialNumber = null,
        public ?string $observedDescription = null,
        public ?int $observedLocationId = null,
        public ?int $observedCustodianEmployeeId = null,
        public ?int $observedCustodianUnitId = null,
        public ?AssetCondition $observedCondition = null,
        public ?string $observations = null,
        public ?string $correctionReason = null,
        public ?array $documentFileIds = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $condition = ! isset($data['observed_condition']) || $data['observed_condition'] === null || $data['observed_condition'] === ''
            ? null
            : ($data['observed_condition'] instanceof AssetCondition
                ? $data['observed_condition']
                : AssetCondition::from((string) $data['observed_condition']));

        $text = static fn (string $key): ?string => isset($data[$key]) && $data[$key] !== '' && $data[$key] !== null ? trim((string) $data[$key]) : null;
        $int = static fn (string $key): ?int => isset($data[$key]) && $data[$key] !== null && $data[$key] !== '' ? (int) $data[$key] : null;

        $fileIds = null;
        if (isset($data['document_file_ids']) && is_array($data['document_file_ids'])) {
            $fileIds = array_values(array_unique(array_map(
                static fn ($id): int => (int) $id,
                array_filter($data['document_file_ids'], static fn ($id): bool => is_numeric($id) && (int) $id > 0)
            )));
        }

        return new self(
            itemId: (int) $data['item_id'],
            verifiedBy: (int) $data['verified_by'],
            notFound: (bool) ($data['not_found'] ?? false),
            requiresReview: (bool) ($data['requires_review'] ?? false),
            observedCode: $text('observed_code'),
            observedSerialNumber: $text('observed_serial_number'),
            observedDescription: $text('observed_description'),
            observedLocationId: $int('observed_location_id'),
            observedCustodianEmployeeId: $int('observed_custodian_employee_id'),
            observedCustodianUnitId: $int('observed_custodian_unit_id'),
            observedCondition: $condition,
            observations: isset($data['observations']) && $data['observations'] !== '' && $data['observations'] !== null ? (string) $data['observations'] : null,
            correctionReason: $text('correction_reason'),
            documentFileIds: $fileIds === [] ? null : $fileIds,
        );
    }
}
