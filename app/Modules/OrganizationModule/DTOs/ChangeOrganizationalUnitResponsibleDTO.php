<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\DTOs;

readonly class ChangeOrganizationalUnitResponsibleDTO
{
    public function __construct(
        public int $unitId,
        public int $newEmployeeId,
        public string $validFrom,
        public ?int $assignedBy = null,
        public ?string $reason = null,
    ) {}
}
