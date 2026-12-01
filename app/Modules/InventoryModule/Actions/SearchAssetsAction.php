<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Models\Asset;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SearchAssetsAction
{
    /** @param array<string, mixed> $filters */
    public function execute(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Asset::query()->with(['category', 'brand', 'location', 'organizationalUnit']);

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('code', 'ilike', $term)
                    ->orWhere('asset_number', 'ilike', $term)
                    ->orWhere('description', 'ilike', $term)
                    ->orWhere('serial_number', 'ilike', $term);
            });
        }

        foreach (['category_id', 'organizational_unit_id', 'location_id', 'status', 'condition'] as $key) {
            if (! empty($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }
}
