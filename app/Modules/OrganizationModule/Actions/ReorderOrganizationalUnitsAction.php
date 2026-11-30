<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Actions;

use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use Illuminate\Support\Facades\DB;

class ReorderOrganizationalUnitsAction
{
    /**
     * @param  array<int, int>  $orderedUnitIds
     */
    public function execute(?int $parentId, array $orderedUnitIds): void
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $orderedUnitIds)));
        if ($uniqueIds === []) {
            return;
        }

        DB::transaction(function () use ($parentId, $uniqueIds): void {
            $units = OrganizationalUnit::query()
                ->whereIn('id', $uniqueIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($units->count() !== count($uniqueIds)) {
                throw OrganizationalUnitHierarchyException::invalidSiblingsForReorder();
            }

            foreach ($uniqueIds as $index => $unitId) {
                $unit = $units->get($unitId);
                $unitParentId = $unit?->parent_id !== null ? (int) $unit->parent_id : null;
                if ($unit === null || $unitParentId !== $parentId) {
                    throw OrganizationalUnitHierarchyException::invalidSiblingsForReorder();
                }

                $unit->update(['sort_order' => $index + 1]);
            }
        });
    }
}
