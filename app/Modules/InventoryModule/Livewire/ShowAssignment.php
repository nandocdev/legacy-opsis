<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\GetAssetAssignmentHistoryAction;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAssignment;
use Livewire\Component;

class ShowAssignment extends Component
{
    public AssetAssignment $assignment;

    public object $detail;

    public function mount(AssetAssignment $assignment): void
    {
        $this->authorize('view', Asset::class);

        $detail = (new GetAssetAssignmentHistoryAction)->find((int) $assignment->id);
        abort_if($detail === null, 404);

        $this->assignment = $assignment;
        $this->detail = $detail;
    }

    public function render()
    {
        return view('inventory::livewire.show-assignment', [
            'assignment' => $this->assignment,
            'detail' => $this->detail,
        ]);
    }
}
