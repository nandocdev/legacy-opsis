<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\SearchAssetMaintenancesAction;
use App\Modules\InventoryModule\Models\Asset;
use Livewire\Component;
use Livewire\WithPagination;

class ListMaintenances extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $maintenance_type = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('viewAny', Asset::class);

        return view('inventory::livewire.list-maintenances', [
            'maintenances' => (new SearchAssetMaintenancesAction)->execute([
                'search' => $this->search,
                'status' => $this->status,
                'maintenance_type' => $this->maintenance_type,
            ]),
        ]);
    }
}
