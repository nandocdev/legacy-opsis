<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Models\AssetBrand;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;
use Illuminate\Support\Facades\DB;

class CreateAssetCatalogAction
{
    public function createCategory(array $data): AssetCategory
    {
        return DB::transaction(fn (): AssetCategory => AssetCategory::query()->create([
            'parent_id' => $data['parent_id'] ?? null,
            'code' => trim((string) $data['code']),
            'name' => trim((string) $data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]));
    }

    public function createBrand(array $data): AssetBrand
    {
        return DB::transaction(fn (): AssetBrand => AssetBrand::query()->create([
            'name' => trim((string) $data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]));
    }

    public function createLocation(array $data): AssetLocation
    {
        return DB::transaction(fn (): AssetLocation => AssetLocation::query()->create([
            'parent_id' => $data['parent_id'] ?? null,
            'code' => trim((string) $data['code']),
            'name' => trim((string) $data['name']),
            'location_type' => (string) $data['location_type'],
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]));
    }
}
