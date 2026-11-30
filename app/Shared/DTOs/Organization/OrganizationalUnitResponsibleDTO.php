<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Organization;

readonly class OrganizationalUnitResponsibleDTO
{
    public function __construct(
        public int $id,
        public int $organizationalUnitId,
        public string $unitCode,
        public string $unitName,
        public int $employeeId,
        public ?int $userId,
        public string $employeeNumber,
        public string $employeeFullName,
        public string $employeeEmail,
        public bool $employeeIsActive,
        public string $validFrom,
        public ?string $validUntil,
        public ?int $assignedBy,
        public ?string $reason,
        public bool $isCurrent,
        public string $status,
    ) {}
}
