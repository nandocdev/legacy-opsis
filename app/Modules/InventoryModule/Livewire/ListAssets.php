<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\SearchAssetsAction;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;
use Livewire\Component;
use Livewire\WithPagination;

class ListAssets extends Component
{
    use WithPagination;

    public string $search = '';

    public ?string $status = null;

    public ?int $category_id = null;

    public ?int $location_id = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('viewAny', Asset::class);

        $assets = (new SearchAssetsAction)->execute([
            'search' => $this->search,
            'status' => $this->status,
            'category_id' => $this->category_id,
            'location_id' => $this->location_id,
        ]);

        return view('inventory::livewire.list-assets', [
            'assets' => $assets,
            'categories' => AssetCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => AssetLocation::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
