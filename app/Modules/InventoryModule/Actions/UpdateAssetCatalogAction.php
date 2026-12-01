<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Enums\AssetLocationType;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Models\AssetBrand;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class UpdateAssetCatalogAction
{
    /** @param array<string, mixed> $data */
    public function updateCategory(AssetCategory $category, array $data): AssetCategory
    {
        return DB::transaction(function () use ($category, $data): AssetCategory {
            $code = isset($data['code']) ? trim((string) $data['code']) : $category->code;

            if (AssetCategory::query()->where('code', $code)->where('id', '!=', $category->id)->exists()) {
                throw AssetDomainException::catalogDuplicateCode($code);
            }

            $parentId = array_key_exists('parent_id', $data)
                ? ($data['parent_id'] !== null && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null)
                : $category->parent_id;

            $this->assertNoCycle($category, $parentId, AssetCategory::class, 'parent_id');

            $category->fill([
                'code' => $code,
                'name' => trim((string) ($data['name'] ?? $category->name)),
                'description' => $data['description'] ?? $category->description,
                'parent_id' => $parentId,
            ]);
            $category->save();

            return $category->refresh();
        });
    }

    /** @param array<string, mixed> $data */
    public function updateBrand(AssetBrand $brand, array $data): AssetBrand
    {
        return DB::transaction(function () use ($brand, $data): AssetBrand {
            $name = isset($data['name']) ? trim((string) $data['name']) : $brand->name;

            if (AssetBrand::query()->where('name', $name)->where('id', '!=', $brand->id)->exists()) {
                throw new AssetDomainException("Ya existe una marca con el nombre {$name}.");
            }

            $brand->fill([
                'name' => $name,
                'description' => $data['description'] ?? $brand->description,
            ]);
            $brand->save();

            return $brand->refresh();
        });
    }

    /** @param array<string, mixed> $data */
    public function updateLocation(AssetLocation $location, array $data): AssetLocation
    {
        return DB::transaction(function () use ($location, $data): AssetLocation {
            $code = isset($data['code']) ? trim((string) $data['code']) : $location->code;

            if (AssetLocation::query()->where('code', $code)->where('id', '!=', $location->id)->exists()) {
                throw AssetDomainException::catalogDuplicateCode($code);
            }

            $parentId = array_key_exists('parent_id', $data)
                ? ($data['parent_id'] !== null && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null)
                : $location->parent_id;

            $this->assertNoCycle($location, $parentId, AssetLocation::class, 'parent_id');

            $type = $data['location_type'] ?? $location->location_type->value;
            if (! AssetLocationType::tryFrom((string) $type)) {
                throw new AssetDomainException("Tipo de ubicación inválido: {$type}.");
            }

            $location->fill([
                'code' => $code,
                'name' => trim((string) ($data['name'] ?? $location->name)),
                'location_type' => (string) $type,
                'description' => $data['description'] ?? $location->description,
                'parent_id' => $parentId,
            ]);
            $location->save();

            return $location->refresh();
        });
    }

    public function setActive(AssetCategory|AssetBrand|AssetLocation $model, bool $active, string $label): Model
    {
        return DB::transaction(function () use ($model, $active, $label): Model {
            if (! $active && $model->assets()->exists()) {
                throw AssetDomainException::catalogInUse($label);
            }

            $model->fill(['is_active' => $active]);
            $model->save();

            return $model->refresh();
        });
    }

    /**
     * @param  class-string<Model>  $class
     */
    private function assertNoCycle(Model $model, ?int $parentId, string $class, string $parentKey): void
    {
        if ($parentId === null) {
            return;
        }

        $seen = [(int) $model->getKey()];
        $current = $parentId;

        while ($current !== null) {
            if (in_array($current, $seen, true)) {
                throw AssetDomainException::catalogCycleNotAllowed();
            }
            $seen[] = $current;
            /** @var Model|null $parent */
            $parent = $class::query()->find($current);
            $current = $parent?->{$parentKey} !== null ? (int) $parent->{$parentKey} : null;
        }
    }
}
