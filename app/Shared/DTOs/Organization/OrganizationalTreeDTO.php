<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Organization;

readonly class OrganizationalTreeDTO
{
    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $roots
     */
    public function __construct(
        public array $roots,
        public int $totalUnits,
    ) {}
}
