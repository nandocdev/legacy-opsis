<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\SearchAssetTransfersAction;
use App\Modules\InventoryModule\Models\Asset;
use Livewire\Component;
use Livewire\WithPagination;

class ListTransfers extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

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

        return view('inventory::livewire.list-transfers', [
            'transfers' => (new SearchAssetTransfersAction)->execute([
                'search' => $this->search,
                'status' => $this->status,
            ]),
        ]);
    }
}
