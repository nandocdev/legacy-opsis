<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Actions;

use App\Modules\OrganizationModule\Events\OrganizationalUnitActivated;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Queries\GetOrganizationalAncestorsQuery;
use Illuminate\Support\Facades\DB;

class ActivateOrganizationalUnitAction
{
    public function __construct(
        private readonly GetOrganizationalAncestorsQuery $ancestorsQuery,
    ) {}

    public function execute(int $unitId): OrganizationalUnit
    {
        $activated = false;

        $unit = DB::transaction(function () use ($unitId, &$activated): OrganizationalUnit {
            $unit = OrganizationalUnit::query()->lockForUpdate()->findOrFail($unitId);

            if ($unit->parent_id !== null) {
                $ancestorIds = $this->ancestorsQuery->execute((int) $unit->id);
                if ($ancestorIds === []) {
                    throw OrganizationalUnitHierarchyException::parentNotFound((int) $unit->parent_id);
                }

                $inactiveAncestor = OrganizationalUnit::query()
                    ->whereIn('id', $ancestorIds)
                    ->where('is_active', false)
                    ->first();

                if ($inactiveAncestor !== null) {
                    throw OrganizationalUnitHierarchyException::inactiveParent((int) $inactiveAncestor->id);
                }
            }

            if ($unit->is_active) {
                return $unit;
            }

            $unit->is_active = true;
            $unit->save();
            $activated = true;

            return $unit;
        });

        if ($activated) {
            event(new OrganizationalUnitActivated(
                unitId: (int) $unit->id,
                code: (string) $unit->code,
            ));
        }

        return $unit;
    }
}
