<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\CreateAssetAction;
use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\Livewire\Forms\AssetForm;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetBrand;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CreateAsset extends Component
{
    public AssetForm $form;

    public function save(): void
    {
        $this->authorize('create', Asset::class);

        $this->form->validate();

        $dto = CreateAssetDTO::fromArray([
            'category_id' => $this->form->category_id,
            'brand_id' => $this->form->brand_id,
            'description' => $this->form->description,
            'model' => $this->form->model,
            'serial_number' => $this->form->serial_number,
            'asset_number' => $this->form->asset_number,
            'organizational_unit_id' => $this->form->organizational_unit_id,
            'location_id' => $this->form->location_id,
            'status' => $this->form->status,
            'condition' => $this->form->condition,
            'acquisition_date' => $this->form->acquisition_date,
            'acquisition_value' => $this->form->acquisition_value,
            'currency' => $this->form->currency,
            'observations' => $this->form->observations,
            'created_by' => Auth::id(),
        ]);

        $asset = app(CreateAssetAction::class)->execute($dto);

        session()->flash('success', "Bien {$asset->code} registrado exitosamente.");

        $this->redirectRoute('inventory.assets.show', ['asset' => $asset->id], navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.create-asset', [
            'categories' => AssetCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => AssetBrand::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => AssetLocation::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => OrganizationalUnit::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
