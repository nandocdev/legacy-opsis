<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Employees;

readonly class EmployeeSummaryDTO
{
    public function __construct(
        public int $id,
        public ?int $userId,
        public string $employeeNumber,
        public string $username,
        public string $firstName,
        public string $lastName,
        public string $fullName,
        public string $email,
        public ?int $organizationalUnitId,
        public ?int $positionId,
        public ?int $teamId,
        public bool $isActive,
    ) {}
}
