<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Organization;

readonly class OrganizationalUnitDTO
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function __construct(
        public int $id,
        public ?int $parentId,
        public string $code,
        public string $name,
        public ?string $acronym,
        public string $type,
        public string $typeLabel,
        public ?string $description,
        public int $sortOrder,
        public bool $isActive,
        public ?array $metadata = null,
    ) {}
}
