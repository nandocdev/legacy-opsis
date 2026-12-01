<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\GetAssetAssignmentHistoryAction;
use App\Modules\InventoryModule\Models\Asset;
use Livewire\Component;
use Livewire\WithPagination;

class ListAssignments extends Component
{
    use WithPagination;

    public string $search = '';

    public string $scope = 'all';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingScope(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('viewAny', Asset::class);

        $filters = ['search' => $this->search];
        if ($this->scope === 'active') {
            $filters['active'] = true;
        } elseif ($this->scope === 'history') {
            $filters['active'] = false;
        }

        return view('inventory::livewire.list-assignments', [
            'assignments' => (new GetAssetAssignmentHistoryAction)->execute($filters),
        ]);
    }
}
