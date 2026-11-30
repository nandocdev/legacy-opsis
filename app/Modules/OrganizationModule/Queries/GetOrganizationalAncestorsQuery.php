<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Queries;

use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Support\OrganizationalUnitMapper;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;
use Illuminate\Support\Facades\DB;

class GetOrganizationalAncestorsQuery
{
    /**
     * Obtiene los IDs de los antecesores ordenados desde la raíz hasta el padre inmediato.
     *
     * @return array<int>
     */
    public function execute(int $unitId): array
    {
        $rows = DB::select('
            WITH RECURSIVE ancestors AS (
                SELECT parent_id, 1 AS depth, ARRAY[id] AS visited
                FROM organizational_units
                WHERE id = ?
                  AND deleted_at IS NULL
                UNION ALL
                SELECT ou.parent_id, a.depth + 1, a.visited || ou.id
                FROM organizational_units ou
                INNER JOIN ancestors a ON ou.id = a.parent_id
                WHERE ou.deleted_at IS NULL
                  AND a.parent_id IS NOT NULL
                  AND NOT (ou.id = ANY(a.visited))
            )
            SELECT parent_id AS id, depth
            FROM ancestors
            WHERE parent_id IS NOT NULL
            ORDER BY depth DESC
        ', [$unitId]);

        return array_map(static fn (object $row): int => (int) $row->id, $rows);
    }

    /**
     * @return array<int, OrganizationalUnitDTO>
     */
    public function executeDTOs(int $unitId): array
    {
        $ancestorIds = $this->execute($unitId);
        if ($ancestorIds === []) {
            return [];
        }

        $units = OrganizationalUnit::query()
            ->whereIn('id', $ancestorIds)
            ->get()
            ->keyBy('id');

        $dtos = [];
        foreach ($ancestorIds as $id) {
            $unit = $units->get($id);
            if ($unit !== null) {
                $dtos[] = OrganizationalUnitMapper::toDTO($unit);
            }
        }

        return $dtos;
    }
}
