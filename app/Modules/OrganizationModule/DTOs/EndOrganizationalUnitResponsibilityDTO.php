<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\DTOs;

readonly class EndOrganizationalUnitResponsibilityDTO
{
    public function __construct(
        public int $unitId,
        public string $validUntil,
        public ?int $endedBy = null,
        public ?string $reason = null,
    ) {}
}
