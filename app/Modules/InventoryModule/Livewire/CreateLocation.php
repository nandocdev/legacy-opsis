<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Livewire\Forms\LocationForm;
use App\Modules\InventoryModule\Models\AssetLocation;
use Livewire\Component;

class CreateLocation extends Component
{
    public LocationForm $form;

    public function mount(): void
    {
        $this->authorize('create', AssetLocation::class);
    }

    public function save(): void
    {
        $this->authorize('create', AssetLocation::class);

        $this->form->validate();

        (new CreateAssetCatalogAction)->createLocation([
            'parent_id' => $this->form->parent_id,
            'code' => $this->form->code,
            'name' => $this->form->name,
            'location_type' => $this->form->location_type,
            'description' => $this->form->description,
        ]);

        session()->flash('success', 'Ubicación creada exitosamente.');

        $this->redirectRoute('inventory.locations.index', navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.create-location', [
            'parents' => AssetLocation::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
