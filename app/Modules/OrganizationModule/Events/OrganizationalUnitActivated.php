<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Events;

readonly class OrganizationalUnitActivated
{
    public function __construct(
        public int $unitId,
        public string $code,
    ) {}
}
