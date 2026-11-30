<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Events;

readonly class EmployeeTransferred
{
    public function __construct(
        public int $employeeId,
        public int $previousOrganizationalUnitId,
        public int $newOrganizationalUnitId,
        public string $validFrom,
        public ?int $assignedBy,
        public ?string $reason,
    ) {}
}
