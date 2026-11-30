<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\GetCurrentAssetAssignmentAction;
use App\Modules\InventoryModule\Actions\ReturnAssetAction;
use App\Modules\InventoryModule\DTOs\ReturnAssetDTO;
use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Livewire\Forms\ReturnForm;
use App\Modules\InventoryModule\Models\Asset;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ReturnAsset extends Component
{
    public Asset $asset;

    public ReturnForm $form;

    public function mount(Asset $asset): void
    {
        $this->authorize('returnAsset', Asset::class);

        $current = (new GetCurrentAssetAssignmentAction)->execute((int) $asset->id);
        abort_if($current === null, 404, 'El bien no tiene asignación vigente.');

        $this->asset = $asset->load(['category', 'location', 'organizationalUnit']);
        $this->form->condition_at_return = $asset->condition->value;
        if ($asset->condition === AssetCondition::Unserviceable || $asset->condition === AssetCondition::Poor) {
            $this->form->result_status = 'damaged';
        }
    }

    public function save(): void
    {
        $this->authorize('returnAsset', Asset::class);

        $this->form->validate();

        (new ReturnAssetAction)->execute(ReturnAssetDTO::fromArray([
            'asset_id' => $this->asset->id,
            'condition_at_return' => $this->form->condition_at_return,
            'result_status' => $this->form->result_status,
            'ended_by' => Auth::id(),
            'received_by' => $this->form->received_by,
            'end_reason' => $this->form->end_reason,
            'observations' => $this->form->observations,
        ]));

        session()->flash('success', 'Devolución registrada exitosamente.');

        $this->redirectRoute('inventory.assets.show', ['asset' => $this->asset->id], navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.return-asset', ['asset' => $this->asset]);
    }
}
