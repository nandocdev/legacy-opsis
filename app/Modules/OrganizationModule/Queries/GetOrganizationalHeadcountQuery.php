<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Queries;

use App\Shared\DTOs\Organization\OrganizationalHeadcountDTO;

/**
 * Contrato de conteo de personal por unidad y subárbol.
 *
 * Dependencia pendiente (Fase 2): PersonnelModule aún no expone un contrato
 * público para consultar dotación por organizational_unit_id.
 */
class GetOrganizationalHeadcountQuery
{
    public function execute(int $unitId): OrganizationalHeadcountDTO
    {
        return new OrganizationalHeadcountDTO(
            unitId: $unitId,
            directCount: null,
            subtreeCount: null,
            available: false,
            reason: 'Pendiente contrato público de PersonnelModule (Fase 2).',
        );
    }
}
