<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class SearchAssetTransfersAction
{
    public function find(int $id): ?object
    {
        return $this->baseQuery()->where('t.id', $id)->first();
    }

    /** @param array<string, mixed> $filters */
    public function execute(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        if (! empty($filters['asset_id'])) {
            $query->where('t.asset_id', (int) $filters['asset_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('t.status', (string) $filters['status']);
        }

        if (! empty($filters['destination_unit_id'])) {
            $query->where('t.destination_unit_id', (int) $filters['destination_unit_id']);
        }

        if (! empty($filters['requested_by'])) {
            $query->where('t.requested_by', (int) $filters['requested_by']);
        }

        if (! empty($filters['requested_from'])) {
            $query->where('t.requested_at', '>=', (string) $filters['requested_from']);
        }

        if (! empty($filters['requested_until'])) {
            $query->where('t.requested_at', '<=', (string) $filters['requested_until']);
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('t.transfer_number', 'ilike', $term)
                    ->orWhere('asset.code', 'ilike', $term)
                    ->orWhere('asset.description', 'ilike', $term);
            });
        }

        return $query->orderByDesc('t.requested_at')->orderByDesc('t.id')->paginate($perPage);
    }

    private function baseQuery(): Builder
    {
        return DB::table('asset_transfers as t')
            ->leftJoin('assets as asset', 'asset.id', '=', 't.asset_id')
            ->leftJoin('organizational_units as ou', 'ou.id', '=', 't.destination_unit_id')
            ->leftJoin('asset_locations as loc', 'loc.id', '=', 't.destination_location_id')
            ->leftJoin('users as req', 'req.id', '=', 't.requested_by')
            ->select([
                't.*',
                'asset.code as asset_code',
                'asset.description as asset_description',
                'ou.name as destination_unit_name',
                'loc.name as destination_location_name',
                'req.name as requested_by_name',
            ]);
    }
}
