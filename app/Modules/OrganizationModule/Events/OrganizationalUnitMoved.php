<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Events;

readonly class OrganizationalUnitMoved
{
    public function __construct(
        public int $unitId,
        public ?int $previousParentId,
        public ?int $newParentId,
    ) {}
}
