<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class GetAssetAuditItemsAction
{
    /** @param array<string, mixed> $filters */
    public function execute(int $auditId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = $this->baseQuery()->where('i.audit_id', $auditId);

        if (! empty($filters['result'])) {
            $query->where('i.result', (string) $filters['result']);
        }

        if (! empty($filters['only_pending'])) {
            $query->where('i.result', 'pending');
        }

        if (! empty($filters['only_discrepancies'])) {
            $query->whereNotIn('i.result', ['pending', 'verified']);
        }

        if (! empty($filters['resolution_status'])) {
            $query->where('i.resolution_status', (string) $filters['resolution_status']);
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('i.expected_code', 'ilike', $term)
                    ->orWhere('i.expected_serial_number', 'ilike', $term)
                    ->orWhere('i.expected_description', 'ilike', $term)
                    ->orWhere('i.observed_code', 'ilike', $term)
                    ->orWhere('i.observed_serial_number', 'ilike', $term);
            });
        }

        return $query->orderBy('i.id')->paginate($perPage);
    }

    private function baseQuery(): Builder
    {
        return DB::table('asset_audit_items as i')
            ->leftJoin('users as verifier', 'verifier.id', '=', 'i.verified_by')
            ->leftJoin('users as resolver', 'resolver.id', '=', 'i.resolved_by')
            ->leftJoin('asset_locations as loc', 'loc.id', '=', 'i.observed_location_id')
            ->select([
                'i.*',
                'verifier.name as verified_by_name',
                'resolver.name as resolved_by_name',
                'loc.name as observed_location_name',
            ]);
    }
}
