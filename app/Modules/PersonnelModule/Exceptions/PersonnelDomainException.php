<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Exceptions;

use DomainException;

class PersonnelDomainException extends DomainException
{
    public static function organizationalUnitNotFound(int $unitId): self
    {
        return new self("La unidad organizacional #{$unitId} no existe.");
    }

    public static function inactiveOrganizationalUnit(int $unitId): self
    {
        return new self("La unidad organizacional #{$unitId} está inactiva y no admite nuevas asignaciones.");
    }

    public static function organizationalUnitRequired(): self
    {
        return new self('El alta de empleado exige una unidad organizacional válida (organizational_unit_id).');
    }

    public static function invalidDateRange(string $from, string $until): self
    {
        return new self("El rango de fechas es inválido: {$until} es anterior a {$from}.");
    }

    public static function selfSupervision(): self
    {
        return new self('Un empleado no puede supervisarse a sí mismo.');
    }

    public static function supervisionCycleDetected(): self
    {
        return new self('La asignación de supervisor generaría un ciclo de supervisión.');
    }

    public static function inactiveSupervisor(int $supervisorId): self
    {
        return new self("El supervisor #{$supervisorId} está inactivo.");
    }
}
