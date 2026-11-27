<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Employees;

readonly class EmployeeSupervisorDTO
{
    public function __construct(
        public int $id,
        public int $employeeId,
        public int $supervisorEmployeeId,
        public string $supervisorName,
        public string $validFrom,
        public ?string $validUntil,
        public ?int $assignedBy,
    ) {}
}
