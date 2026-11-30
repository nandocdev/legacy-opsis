<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Support;

use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\Position;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;
use App\Shared\DTOs\Organization\PositionCatalogDTO;

class OrganizationalUnitMapper
{
    public static function toDTO(OrganizationalUnit $unit): OrganizationalUnitDTO
    {
        $type = $unit->type instanceof OrganizationalUnitType
            ? $unit->type
            : OrganizationalUnitType::from((string) $unit->type);

        return new OrganizationalUnitDTO(
            id: (int) $unit->id,
            parentId: $unit->parent_id !== null ? (int) $unit->parent_id : null,
            code: (string) $unit->code,
            name: (string) $unit->name,
            acronym: $unit->acronym,
            type: $type->value,
            typeLabel: $type->label(),
            description: $unit->description,
            sortOrder: (int) $unit->sort_order,
            isActive: (bool) $unit->is_active,
            metadata: is_array($unit->metadata) ? $unit->metadata : null,
        );
    }

    public static function positionToDTO(Position $position): PositionCatalogDTO
    {
        return new PositionCatalogDTO(
            id: (int) $position->id,
            departmentId: $position->department_id !== null ? (int) $position->department_id : null,
            positionCode: (string) $position->position_code,
            name: (string) $position->name,
            description: $position->description,
            salary: $position->salary !== null ? (string) $position->salary : null,
            isActive: (bool) $position->is_active,
            organizationalUnitId: $position->organizational_unit_id !== null ? (int) $position->organizational_unit_id : null,
        );
    }
}
