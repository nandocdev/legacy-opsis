<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Events;

readonly class EmployeeOrganizationalUnitAssigned
{
    public function __construct(
        public int $employeeId,
        public int $organizationalUnitId,
        public string $validFrom,
        public ?int $assignedBy,
    ) {}
}
