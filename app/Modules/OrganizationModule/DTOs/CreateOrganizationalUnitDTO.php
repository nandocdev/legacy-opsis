<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\DTOs;

use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;

readonly class CreateOrganizationalUnitDTO
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function __construct(
        public ?int $parentId,
        public string $code,
        public string $name,
        public OrganizationalUnitType $type,
        public ?string $acronym = null,
        public ?string $description = null,
        public int $sortOrder = 0,
        public bool $isActive = true,
        public ?array $metadata = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $type = $data['type'] instanceof OrganizationalUnitType
            ? $data['type']
            : OrganizationalUnitType::from((string) $data['type']);

        return new self(
            parentId: isset($data['parent_id']) && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null,
            code: trim((string) $data['code']),
            name: trim((string) $data['name']),
            type: $type,
            acronym: isset($data['acronym']) && $data['acronym'] !== '' ? trim((string) $data['acronym']) : null,
            description: isset($data['description']) && $data['description'] !== '' ? (string) $data['description'] : null,
            sortOrder: (int) ($data['sort_order'] ?? 0),
            isActive: (bool) ($data['is_active'] ?? true),
            metadata: isset($data['metadata']) && is_array($data['metadata']) ? $data['metadata'] : null,
        );
    }
}
