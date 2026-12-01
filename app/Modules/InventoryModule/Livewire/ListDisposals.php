<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\SearchAssetDisposalsAction;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Livewire\Component;
use Livewire\WithPagination;

class ListDisposals extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $reason = '';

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
        $this->authorize('viewAny', AssetDisposal::class);

        return view('inventory::livewire.list-disposals', [
            'disposals' => (new SearchAssetDisposalsAction)->execute([
                'search' => $this->search,
                'status' => $this->status,
                'reason' => $this->reason,
            ]),
        ]);
    }
}
