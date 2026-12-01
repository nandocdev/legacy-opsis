<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class UpdateAssetAuditDTO
{
    public function __construct(
        public int $auditId,
        public ?string $name = null,
        public ?string $description = null,
        public ?string $scheduledAt = null,
        public ?int $responsibleUserId = null,
        public ?string $observations = null,
        public ?int $updatedBy = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $text = static fn (string $key): ?string => array_key_exists($key, $data) && $data[$key] !== '' && $data[$key] !== null ? (string) $data[$key] : null;

        return new self(
            auditId: (int) $data['audit_id'],
            name: $text('name') !== null ? trim($text('name')) : null,
            description: $text('description'),
            scheduledAt: $text('scheduled_at'),
            responsibleUserId: array_key_exists('responsible_user_id', $data) && $data['responsible_user_id'] !== '' && $data['responsible_user_id'] !== null ? (int) $data['responsible_user_id'] : null,
            observations: $text('observations'),
            updatedBy: isset($data['updated_by']) && $data['updated_by'] !== '' && $data['updated_by'] !== null ? (int) $data['updated_by'] : null,
        );
    }
}
