<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Organization;

use App\Shared\DTOs\Organization\OrganizationalUnitDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitResponsibleDTO;

interface OrganizationalUnitResponsibilityQueryInterface
{
    public function getCurrentResponsible(int $unitId, ?string $asOfDate = null): ?OrganizationalUnitResponsibleDTO;

    /**
     * @return array<int, OrganizationalUnitResponsibleDTO>
     */
    public function getResponsibilityHistory(int $unitId): array;

    /**
     * @return array<int, OrganizationalUnitResponsibleDTO>
     */
    public function getUnitsByResponsibleEmployee(int $employeeId, ?string $asOfDate = null, bool $onlyCurrent = true): array;

    /**
     * @param  array<int, int>  $unitIds
     * @return array<int, OrganizationalUnitResponsibleDTO>
     */
    public function getCurrentResponsiblesForUnits(array $unitIds, ?string $asOfDate = null): array;

    /**
     * @return array<int, OrganizationalUnitDTO>
     */
    public function getUnitsWithoutResponsible(?string $asOfDate = null, bool $onlyActiveUnits = true): array;
}
