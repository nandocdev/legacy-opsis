<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Exceptions;

use DomainException;

class OrganizationalScopeException extends DomainException
{
    public static function unitNotFound(int $unitId): self
    {
        return new self("La unidad organizacional #{$unitId} no existe.");
    }

    public static function inactiveUnit(int $unitId): self
    {
        return new self("La unidad organizacional #{$unitId} está inactiva y no puede recibir ámbitos de acceso.");
    }

    public static function invalidDateRange(string $from, string $until): self
    {
        return new self("La fecha de fin ({$until}) no puede ser anterior a la fecha de inicio ({$from}).");
    }

    public static function alreadyRevoked(int $scopeId): self
    {
        return new self("El ámbito organizacional #{$scopeId} ya fue revocado y no puede modificarse.");
    }
}
