<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Actions;

use App\Modules\OrganizationModule\Events\OrganizationalUnitMoved;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Queries\GetOrganizationalDescendantsQuery;
use Illuminate\Support\Facades\DB;

class MoveOrganizationalUnitAction
{
    public function __construct(
        private readonly GetOrganizationalDescendantsQuery $descendantsQuery,
    ) {}

    public function execute(int $unitId, ?int $newParentId): OrganizationalUnit
    {
        $previousParentId = null;
        $moved = false;

        $unit = DB::transaction(function () use ($unitId, $newParentId, &$previousParentId, &$moved): OrganizationalUnit {
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(?)', [crc32('organizational_units_hierarchy')]);
            }

            $unit = OrganizationalUnit::query()->lockForUpdate()->findOrFail($unitId);

            if ($newParentId === (int) $unit->id) {
                throw OrganizationalUnitHierarchyException::selfParent();
            }

            if ($newParentId !== null) {
                $parent = OrganizationalUnit::query()->find($newParentId);
                if ($parent === null) {
                    throw OrganizationalUnitHierarchyException::parentNotFound($newParentId);
                }

                if ($unit->is_active && ! $parent->is_active) {
                    throw OrganizationalUnitHierarchyException::inactiveParent($newParentId);
                }

                $descendantIds = $this->descendantsQuery->execute((int) $unit->id);
                if (in_array($newParentId, $descendantIds, true)) {
                    throw OrganizationalUnitHierarchyException::cycleDetected();
                }
            }

            $previousParentId = $unit->parent_id !== null ? (int) $unit->parent_id : null;

            if ($previousParentId === $newParentId) {
                return $unit;
            }

            $unit->parent_id = $newParentId;
            $unit->save();
            $moved = true;

            return $unit;
        });

        if ($moved) {
            event(new OrganizationalUnitMoved(
                unitId: (int) $unit->id,
                previousParentId: $previousParentId,
                newParentId: $newParentId,
            ));
        }

        return $unit;
    }
}
