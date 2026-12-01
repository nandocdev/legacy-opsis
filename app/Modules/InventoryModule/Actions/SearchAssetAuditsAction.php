<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class SearchAssetAuditsAction
{
    public function find(int $id): ?object
    {
        return $this->baseQuery()->where('a.id', $id)->first();
    }

    /** @param array<string, mixed> $filters */
    public function execute(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        if (! empty($filters['status'])) {
            $query->where('a.status', (string) $filters['status']);
        }

        if (! empty($filters['scope_type'])) {
            $query->where('a.scope_type', (string) $filters['scope_type']);
        }

        if (! empty($filters['scope_unit_id'])) {
            $query->where('a.scope_unit_id', (int) $filters['scope_unit_id']);
        }

        if (! empty($filters['scope_location_id'])) {
            $query->where('a.scope_location_id', (int) $filters['scope_location_id']);
        }

        if (! empty($filters['responsible_user_id'])) {
            $query->where('a.responsible_user_id', (int) $filters['responsible_user_id']);
        }

        if (! empty($filters['scheduled_from'])) {
            $query->where('a.scheduled_at', '>=', (string) $filters['scheduled_from']);
        }

        if (! empty($filters['scheduled_until'])) {
            $query->where('a.scheduled_at', '<=', (string) $filters['scheduled_until']);
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('a.audit_number', 'ilike', $term)
                    ->orWhere('a.name', 'ilike', $term);
            });
        }

        return $query->orderByDesc('a.id')->paginate($perPage);
    }

    private function baseQuery(): Builder
    {
        return DB::table('asset_audits as a')
            ->leftJoin('users as resp', 'resp.id', '=', 'a.responsible_user_id')
            ->leftJoin('organizational_units as ou', 'ou.id', '=', 'a.scope_unit_id')
            ->leftJoin('asset_locations as loc', 'loc.id', '=', 'a.scope_location_id')
            ->select([
                'a.*',
                'resp.name as responsible_name',
                'ou.name as scope_unit_name',
                'loc.name as scope_location_name',
            ]);
    }
}
