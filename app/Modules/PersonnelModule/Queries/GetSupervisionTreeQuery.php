<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Queries;

use Illuminate\Support\Facades\DB;

class GetSupervisionTreeQuery
{
    /**
     * Obtiene todos los IDs de subordinados (directos e indirectos) usando CTE recursivo en PostgreSQL.
     *
     * @return array<int>
     */
    public function execute(int $supervisorEmployeeId): array
    {
        $rows = DB::select('
            WITH RECURSIVE subordinates AS (
                SELECT employee_id, ARRAY[employee_id] AS visited
                FROM employee_supervisors
                WHERE supervisor_employee_id = ?
                  AND valid_until IS NULL
                UNION ALL
                SELECT es.employee_id, s.visited || es.employee_id
                FROM employee_supervisors es
                INNER JOIN subordinates s ON es.supervisor_employee_id = s.employee_id
                WHERE es.valid_until IS NULL
                  AND NOT (es.employee_id = ANY(s.visited))
            )
            SELECT employee_id FROM subordinates
        ', [$supervisorEmployeeId]);

        return array_map(static fn (object $row): int => (int) $row->employee_id, $rows);
    }
}
