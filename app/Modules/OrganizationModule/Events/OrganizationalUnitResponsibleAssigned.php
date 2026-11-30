<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Events;

readonly class OrganizationalUnitResponsibleAssigned
{
    public function __construct(
        public int $unitId,
        public int $employeeId,
        public string $validFrom,
        public ?string $validUntil,
        public ?int $assignedBy,
        public ?string $reason,
    ) {}
}
