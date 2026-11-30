<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Models\AssetBrand;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;

class AssetCatalogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.viewAny');
    }

    public function create(User $user): bool
    {
        return $user->can('inventory.create');
    }

    public function update(User $user, AssetCategory|AssetBrand|AssetLocation|null $model = null): bool
    {
        return $user->can('inventory.update');
    }
}
