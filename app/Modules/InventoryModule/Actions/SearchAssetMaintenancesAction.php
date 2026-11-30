<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class SearchAssetMaintenancesAction
{
    public function find(int $id): ?object
    {
        return $this->baseQuery()->where('m.id', $id)->first();
    }

    /** @param array<string, mixed> $filters */
    public function execute(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        if (! empty($filters['asset_id'])) {
            $query->where('m.asset_id', (int) $filters['asset_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('m.status', (string) $filters['status']);
        }

        if (! empty($filters['maintenance_type'])) {
            $query->where('m.maintenance_type', (string) $filters['maintenance_type']);
        }

        if (! empty($filters['priority'])) {
            $query->where('m.priority', (string) $filters['priority']);
        }

        if (! empty($filters['technician_user_id'])) {
            $query->where('m.technician_user_id', (int) $filters['technician_user_id']);
        }

        if (! empty($filters['provider'])) {
            $query->where('m.provider_name', 'ilike', '%'.trim((string) $filters['provider']).'%');
        }

        if (! empty($filters['requested_from'])) {
            $query->where('m.requested_at', '>=', (string) $filters['requested_from']);
        }

        if (! empty($filters['requested_until'])) {
            $query->where('m.requested_at', '<=', (string) $filters['requested_until']);
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('m.maintenance_number', 'ilike', $term)
                    ->orWhere('asset.code', 'ilike', $term)
                    ->orWhere('asset.description', 'ilike', $term);
            });
        }

        return $query->orderByDesc('m.requested_at')->orderByDesc('m.id')->paginate($perPage);
    }

    private function baseQuery(): Builder
    {
        return DB::table('asset_maintenances as m')
            ->leftJoin('assets as asset', 'asset.id', '=', 'm.asset_id')
            ->leftJoin('users as req', 'req.id', '=', 'm.requested_by')
            ->leftJoin('users as tech', 'tech.id', '=', 'm.technician_user_id')
            ->select([
                'm.*',
                'asset.code as asset_code',
                'asset.description as asset_description',
                'req.name as requested_by_name',
                'tech.name as technician_name',
            ]);
    }
}
