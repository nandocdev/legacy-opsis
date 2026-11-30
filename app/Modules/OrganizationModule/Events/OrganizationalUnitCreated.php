<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Events;

readonly class OrganizationalUnitCreated
{
    public function __construct(
        public int $unitId,
        public ?int $parentId,
        public string $code,
        public string $name,
        public string $type,
        public bool $isActive,
    ) {}
}
