<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\SearchAssetAuditsAction;
use App\Modules\InventoryModule\Models\AssetAudit;
use Livewire\Component;
use Livewire\WithPagination;

class ListAudits extends Component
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
        $this->authorize('viewAny', AssetAudit::class);

        return view('inventory::livewire.list-audits', [
            'audits' => (new SearchAssetAuditsAction)->execute([
                'search' => $this->search,
                'status' => $this->status,
            ]),
        ]);
    }
}
