<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Exceptions;

use DomainException;

class OrganizationalUnitResponsibilityException extends DomainException
{
    public static function unitNotFound(int $unitId): self
    {
        return new self("La unidad organizacional [{$unitId}] no existe.");
    }

    public static function inactiveUnit(int $unitId): self
    {
        return new self("La unidad organizacional [{$unitId}] se encuentra inactiva.");
    }

    public static function employeeNotFound(int $employeeId): self
    {
        return new self("El empleado [{$employeeId}] no existe.");
    }

    public static function inactiveEmployee(int $employeeId): self
    {
        return new self("El empleado [{$employeeId}] está inactivo y no puede asumir la responsabilidad de una unidad.");
    }

    public static function invalidDateRange(string $validFrom, string $validUntil): self
    {
        return new self("La fecha de fin [{$validUntil}] no puede ser anterior a la fecha de inicio [{$validFrom}].");
    }

    public static function overlappingPeriod(int $unitId, string $validFrom, ?string $validUntil): self
    {
        $end = $validUntil ?? 'indefinido';

        return new self("El período [{$validFrom} .. {$end}] se superpone con una responsabilidad existente en la unidad [{$unitId}].");
    }

    public static function noActiveResponsibility(int $unitId): self
    {
        return new self("La unidad organizacional [{$unitId}] no tiene una responsabilidad abierta o vigente.");
    }

    public static function alreadyHasOpenResponsibility(int $unitId): self
    {
        return new self("La unidad organizacional [{$unitId}] ya cuenta con un responsable vigente. Utiliza la acción de cambio de responsable.");
    }
}
