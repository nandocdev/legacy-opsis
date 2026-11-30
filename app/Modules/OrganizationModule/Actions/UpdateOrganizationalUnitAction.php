<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Actions;

use App\Modules\OrganizationModule\DTOs\UpdateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Events\OrganizationalUnitUpdated;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use Illuminate\Support\Facades\DB;

class UpdateOrganizationalUnitAction
{
    public function execute(int $unitId, UpdateOrganizationalUnitDTO $dto): OrganizationalUnit
    {
        $unit = DB::transaction(function () use ($unitId, $dto): OrganizationalUnit {
            $unit = OrganizationalUnit::query()->findOrFail($unitId);

            $duplicate = OrganizationalUnit::query()
                ->where('code', $dto->code)
                ->where('id', '!=', $unit->id)
                ->exists();

            if ($duplicate) {
                throw OrganizationalUnitHierarchyException::duplicateCode($dto->code);
            }

            $payload = [
                'code' => $dto->code,
                'name' => $dto->name,
                'acronym' => $dto->acronym,
                'description' => $dto->description,
                'type' => $dto->type->value,
                'sort_order' => $dto->sortOrder,
            ];

            if ($dto->metadata !== null) {
                $payload['metadata'] = $dto->metadata;
            }

            $unit->update($payload);

            return $unit;
        });

        event(new OrganizationalUnitUpdated(
            unitId: (int) $unit->id,
            code: (string) $unit->code,
            name: (string) $unit->name,
            type: $unit->type->value,
        ));

        return $unit;
    }
}
