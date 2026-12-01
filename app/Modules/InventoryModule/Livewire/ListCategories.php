<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Models\AssetCategory;
use Livewire\Component;
use Livewire\WithPagination;

class ListCategories extends Component
{
    use WithPagination;

    public function render()
    {
        $this->authorize('viewAny', AssetCategory::class);

        return view('inventory::livewire.list-categories', [
            'categories' => AssetCategory::query()->with('parent')->orderBy('sort_order')->orderBy('name')->paginate(20),
        ]);
    }
}
