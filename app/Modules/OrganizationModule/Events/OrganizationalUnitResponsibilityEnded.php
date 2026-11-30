<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Events;

readonly class OrganizationalUnitResponsibilityEnded
{
    public function __construct(
        public int $unitId,
        public int $employeeId,
        public string $validUntil,
        public ?int $endedBy,
        public ?string $reason,
    ) {}
}
