<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Employees;

readonly class EmployeeOrganizationalAssignmentDTO
{
    public function __construct(
        public int $id,
        public int $employeeId,
        public int $organizationalUnitId,
        public string $validFrom,
        public ?string $validUntil,
        public ?int $assignedBy,
        public ?string $reason,
    ) {}
}
