<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Employees;

use App\Shared\DTOs\Employees\EmployeeSummaryDTO;

interface EmployeeDirectoryQueryInterface
{
    /**
     * @return array<int, EmployeeSummaryDTO>
     */
    public function search(?string $term = null, ?int $organizationalUnitId = null, ?bool $isActive = null): array;

    public function findById(int $employeeId): ?EmployeeSummaryDTO;

    /**
     * @return array<int, EmployeeSummaryDTO>
     */
    public function getActiveByOrganizationalUnit(int $organizationalUnitId): array;

    /**
     * @return array<int, EmployeeSummaryDTO>
     */
    public function searchScoped(int $userId, ?string $term = null, ?int $organizationalUnitId = null, ?bool $isActive = null): array;

    public function findScoped(int $userId, int $employeeId): ?EmployeeSummaryDTO;
}
