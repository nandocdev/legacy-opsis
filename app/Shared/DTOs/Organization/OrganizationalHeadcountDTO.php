<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Organization;

readonly class OrganizationalHeadcountDTO
{
    public function __construct(
        public int $unitId,
        public ?int $directCount,
        public ?int $subtreeCount,
        public bool $available,
        public ?string $reason = null,
    ) {}
}
