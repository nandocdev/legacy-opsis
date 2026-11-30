<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Events;

readonly class OrganizationalUnitResponsibleChanged
{
    public function __construct(
        public int $unitId,
        public int $previousEmployeeId,
        public int $newEmployeeId,
        public string $validFrom,
        public ?int $assignedBy,
        public ?string $reason,
    ) {}
}
