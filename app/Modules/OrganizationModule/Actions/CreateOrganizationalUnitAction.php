<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Actions;

use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Events\OrganizationalUnitCreated;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use Illuminate\Support\Facades\DB;

class CreateOrganizationalUnitAction
{
    public function execute(CreateOrganizationalUnitDTO $dto): OrganizationalUnit
    {
        $unit = DB::transaction(function () use ($dto): OrganizationalUnit {
            if ($dto->parentId !== null) {
                $parent = OrganizationalUnit::query()->find($dto->parentId);
                if ($parent === null) {
                    throw OrganizationalUnitHierarchyException::parentNotFound($dto->parentId);
                }

                if ($dto->isActive && ! $parent->is_active) {
                    throw OrganizationalUnitHierarchyException::inactiveParent($dto->parentId);
                }
            }

            if (OrganizationalUnit::query()->where('code', $dto->code)->exists()) {
                throw OrganizationalUnitHierarchyException::duplicateCode($dto->code);
            }

            return OrganizationalUnit::query()->create([
                'parent_id' => $dto->parentId,
                'code' => $dto->code,
                'name' => $dto->name,
                'acronym' => $dto->acronym,
                'description' => $dto->description,
                'type' => $dto->type->value,
                'sort_order' => $dto->sortOrder,
                'is_active' => $dto->isActive,
                'metadata' => $dto->metadata,
            ]);
        });

        event(new OrganizationalUnitCreated(
            unitId: (int) $unit->id,
            parentId: $unit->parent_id !== null ? (int) $unit->parent_id : null,
            code: (string) $unit->code,
            name: (string) $unit->name,
            type: $unit->type->value,
            isActive: (bool) $unit->is_active,
        ));

        return $unit;
    }
}
