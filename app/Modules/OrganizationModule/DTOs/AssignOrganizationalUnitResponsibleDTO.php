<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\DTOs;

readonly class AssignOrganizationalUnitResponsibleDTO
{
    public function __construct(
        public int $unitId,
        public int $employeeId,
        public string $validFrom,
        public ?string $validUntil = null,
        public ?int $assignedBy = null,
        public ?string $reason = null,
    ) {}
}
