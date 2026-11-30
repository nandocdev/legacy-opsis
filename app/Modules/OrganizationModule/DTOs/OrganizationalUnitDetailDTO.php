<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\DTOs;

use App\Shared\DTOs\Organization\OrganizationalUnitDTO;

readonly class OrganizationalUnitDetailDTO
{
    /**
     * @param  array<int, OrganizationalUnitDTO>  $children
     * @param  array<int, OrganizationalUnitDTO>  $ancestors
     */
    public function __construct(
        public OrganizationalUnitDTO $unit,
        public ?OrganizationalUnitDTO $parent,
        public array $children,
        public array $ancestors,
        public int $descendantCount,
        public ?string $createdAt = null,
        public ?string $updatedAt = null,
    ) {}
}
