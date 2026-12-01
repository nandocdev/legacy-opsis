<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class SearchAssetDisposalsAction
{
    public function find(int $id): ?object
    {
        return $this->baseQuery()->where('d.id', $id)->first();
    }

    /** @param array<string, mixed> $filters */
    public function execute(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        if (! empty($filters['asset_id'])) {
            $query->where('d.asset_id', (int) $filters['asset_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('d.status', (string) $filters['status']);
        }

        if (! empty($filters['reason'])) {
            $query->where('d.reason', (string) $filters['reason']);
        }

        if (! empty($filters['method'])) {
            $query->where('d.method', (string) $filters['method']);
        }

        if (! empty($filters['requested_by'])) {
            $query->where('d.requested_by', (int) $filters['requested_by']);
        }

        if (! empty($filters['requested_from'])) {
            $query->where('d.requested_at', '>=', (string) $filters['requested_from']);
        }

        if (! empty($filters['requested_until'])) {
            $query->where('d.requested_at', '<=', (string) $filters['requested_until']);
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('d.disposal_number', 'ilike', $term)
                    ->orWhere('asset.code', 'ilike', $term)
                    ->orWhere('asset.description', 'ilike', $term);
            });
        }

        return $query->orderByDesc('d.requested_at')->orderByDesc('d.id')->paginate($perPage);
    }

    private function baseQuery(): Builder
    {
        return DB::table('asset_disposals as d')
            ->leftJoin('assets as asset', 'asset.id', '=', 'd.asset_id')
            ->leftJoin('users as req', 'req.id', '=', 'd.requested_by')
            ->leftJoin('asset_maintenances as m', 'm.id', '=', 'd.source_maintenance_id')
            ->select([
                'd.*',
                'asset.code as asset_code',
                'asset.description as asset_description',
                'req.name as requested_by_name',
                'm.maintenance_number as source_maintenance_number',
            ]);
    }
}
