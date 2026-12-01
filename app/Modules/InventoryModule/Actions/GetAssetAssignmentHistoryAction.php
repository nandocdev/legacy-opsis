<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class GetAssetAssignmentHistoryAction
{
    public function find(int $id): ?object
    {
        return $this->baseQuery()->where('a.id', $id)->first();
    }

    /** @param array<string, mixed> $filters */
    public function execute(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        if (! empty($filters['asset_id'])) {
            $query->where('a.asset_id', (int) $filters['asset_id']);
        }

        if (array_key_exists('active', $filters) && $filters['active'] !== null && $filters['active'] !== '') {
            if ((bool) $filters['active']) {
                $query->whereNull('a.ended_at');
            } else {
                $query->whereNotNull('a.ended_at');
            }
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('asset.code', 'ilike', $term)
                    ->orWhere('asset.description', 'ilike', $term);
            });
        }

        return $query->orderByDesc('a.assigned_at')->orderByDesc('a.id')->paginate($perPage);
    }

    private function baseQuery(): Builder
    {
        return DB::table('asset_assignments as a')
            ->leftJoin('assets as asset', 'asset.id', '=', 'a.asset_id')
            ->leftJoin('employees as e', 'e.id', '=', 'a.custodian_employee_id')
            ->leftJoin('organizational_units as cu', 'cu.id', '=', 'a.custodian_unit_id')
            ->leftJoin('organizational_units as ou', 'ou.id', '=', 'a.organizational_unit_id')
            ->leftJoin('asset_locations as loc', 'loc.id', '=', 'a.location_id')
            ->leftJoin('users as ab', 'ab.id', '=', 'a.assigned_by')
            ->select([
                'a.*',
                'asset.code as asset_code',
                'asset.description as asset_description',
                DB::raw("CONCAT(e.first_name, ' ', e.last_name) as custodian_employee_name"),
                'cu.name as custodian_unit_name',
                'ou.name as organizational_unit_name',
                'loc.name as location_name',
                'ab.name as assigned_by_name',
            ]);
    }
}
