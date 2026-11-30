<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Organization;

readonly class PositionCatalogDTO
{
    public function __construct(
        public int $id,
        public ?int $departmentId,
        public string $positionCode,
        public string $name,
        public ?string $description,
        public ?string $salary,
        public bool $isActive,
        public ?int $organizationalUnitId = null,
    ) {}
}
