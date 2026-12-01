<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Models\AssetLocation;
use Livewire\Component;
use Livewire\WithPagination;

class ListLocations extends Component
{
    use WithPagination;

    public function render()
    {
        $this->authorize('viewAny', AssetLocation::class);

        return view('inventory::livewire.list-locations', [
            'locations' => AssetLocation::query()->with('parent')->orderBy('sort_order')->orderBy('name')->paginate(20),
        ]);
    }
}
