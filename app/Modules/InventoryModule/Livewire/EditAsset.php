<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\UpdateAssetAction;
use App\Modules\InventoryModule\DTOs\UpdateAssetDTO;
use App\Modules\InventoryModule\Livewire\Forms\AssetForm;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetBrand;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class EditAsset extends Component
{
    public Asset $asset;

    public AssetForm $form;

    public function mount(Asset $asset): void
    {
        $this->authorize('update', $asset);
        $this->asset = $asset;
        $this->form->fill([
            'category_id' => $asset->category_id,
            'brand_id' => $asset->brand_id,
            'description' => $asset->description,
            'model' => $asset->model,
            'serial_number' => $asset->serial_number,
            'asset_number' => $asset->asset_number,
            'organizational_unit_id' => $asset->organizational_unit_id,
            'location_id' => $asset->location_id,
            'status' => $asset->status->value,
            'condition' => $asset->condition->value,
            'acquisition_date' => $asset->acquisition_date?->format('Y-m-d'),
            'acquisition_value' => $asset->acquisition_value !== null ? (string) $asset->acquisition_value : null,
            'currency' => $asset->currency,
            'observations' => $asset->observations,
        ]);
    }

    public function save(): void
    {
        $this->authorize('update', $this->asset);

        $this->form->validate();

        $dto = UpdateAssetDTO::fromArray([
            'category_id' => $this->form->category_id,
            'brand_id' => $this->form->brand_id,
            'description' => $this->form->description,
            'model' => $this->form->model,
            'serial_number' => $this->form->serial_number,
            'asset_number' => $this->form->asset_number,
            'status' => $this->form->status,
            'condition' => $this->form->condition,
            'acquisition_date' => $this->form->acquisition_date,
            'acquisition_value' => $this->form->acquisition_value,
            'currency' => $this->form->currency,
            'observations' => $this->form->observations,
            'updated_by' => Auth::id(),
        ]);

        (new UpdateAssetAction)->execute($this->asset, $dto);

        session()->flash('success', 'Bien actualizado exitosamente.');

        $this->redirectRoute('inventory.assets.show', ['asset' => $this->asset->id], navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.edit-asset', [
            'categories' => AssetCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => AssetBrand::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => AssetLocation::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
