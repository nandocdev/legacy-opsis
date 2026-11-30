<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Exceptions;

use DomainException;

class OrganizationalUnitHierarchyException extends DomainException
{
    public static function selfParent(): self
    {
        return new self('Una unidad organizacional no puede ser su propio padre.');
    }

    public static function cycleDetected(): self
    {
        return new self('No se puede mover una unidad debajo de sí misma o de uno de sus descendientes.');
    }

    public static function parentNotFound(int $parentId): self
    {
        return new self("La unidad superior #{$parentId} no existe.");
    }

    public static function inactiveParent(int $parentId): self
    {
        return new self("La unidad superior #{$parentId} está inactiva.");
    }

    public static function duplicateCode(string $code): self
    {
        return new self("Ya existe una unidad organizacional activa con el código '{$code}'.");
    }

    public static function hasActiveChildren(int $unitId): self
    {
        return new self("No se puede desactivar la unidad #{$unitId} porque tiene unidades dependientes activas.");
    }

    public static function hasActiveEmployees(int $unitId): self
    {
        return new self("No se puede desactivar la unidad #{$unitId} porque tiene empleados activos asignados.");
    }

    public static function invalidSiblingsForReorder(): self
    {
        return new self('Todas las unidades a reordenar deben pertenecer a la misma unidad superior.');
    }
}
