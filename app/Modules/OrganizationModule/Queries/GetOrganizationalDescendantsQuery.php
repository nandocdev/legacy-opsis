<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Queries;

use Illuminate\Support\Facades\DB;

class GetOrganizationalDescendantsQuery
{
    /**
     * Obtiene los IDs de todas las unidades descendientes usando CTE recursivo en PostgreSQL.
     *
     * @return array<int>
     */
    public function execute(int $unitId, bool $onlyActive = false): array
    {
        $activeFilter = $onlyActive ? 'AND is_active = true' : '';

        $rows = DB::select("
            WITH RECURSIVE descendants AS (
                SELECT id, ARRAY[id] AS path
                FROM organizational_units
                WHERE parent_id = ?
                  AND deleted_at IS NULL
                  {$activeFilter}
                UNION ALL
                SELECT ou.id, d.path || ou.id
                FROM organizational_units ou
                INNER JOIN descendants d ON ou.parent_id = d.id
                WHERE ou.deleted_at IS NULL
                  {$activeFilter}
                  AND NOT (ou.id = ANY(d.path))
            )
            SELECT id FROM descendants
        ", [$unitId]);

        return array_map(static fn (object $row): int => (int) $row->id, $rows);
    }
}
