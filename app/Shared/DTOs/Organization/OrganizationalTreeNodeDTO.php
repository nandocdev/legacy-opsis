<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Organization;

readonly class OrganizationalTreeNodeDTO
{
    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $children
     */
    public function __construct(
        public OrganizationalUnitDTO $unit,
        public int $depth,
        public array $children = [],
    ) {}
}
