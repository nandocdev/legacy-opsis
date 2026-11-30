<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\GetAssetAssignmentHistoryAction;
use App\Modules\InventoryModule\Actions\GetAssetAuditHistoryAction;
use App\Modules\InventoryModule\Actions\GetAssetDetailsAction;
use App\Modules\InventoryModule\Actions\SearchAssetMaintenancesAction;
use App\Modules\InventoryModule\Actions\SearchAssetTransfersAction;
use App\Modules\InventoryModule\Models\Asset;
use Livewire\Component;

class ShowAsset extends Component
{
    public Asset $asset;

    public function mount(Asset $asset): void
    {
        $this->authorize('view', $asset);
        $this->asset = (new GetAssetDetailsAction)->execute($asset);
    }

    public function render()
    {
        $assignments = (new GetAssetAssignmentHistoryAction)->execute(['asset_id' => (int) $this->asset->id], 20);

        $transfers = (new SearchAssetTransfersAction)->execute(['asset_id' => (int) $this->asset->id], 10);

        $maintenances = (new SearchAssetMaintenancesAction)->execute(['asset_id' => (int) $this->asset->id], 10);

        $audits = (new GetAssetAuditHistoryAction)->forAsset((int) $this->asset->id, 10);

        return view('inventory::livewire.show-asset', ['asset' => $this->asset, 'assignments' => $assignments, 'transfers' => $transfers, 'maintenances' => $maintenances, 'audits' => $audits]);
    }
}
