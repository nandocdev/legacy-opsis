<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Models\AssetBrand;
use Livewire\Component;
use Livewire\WithPagination;

class ListBrands extends Component
{
    use WithPagination;

    public function render()
    {
        $this->authorize('viewAny', AssetBrand::class);

        return view('inventory::livewire.list-brands', [
            'brands' => AssetBrand::query()->orderBy('name')->paginate(20),
        ]);
    }
}
