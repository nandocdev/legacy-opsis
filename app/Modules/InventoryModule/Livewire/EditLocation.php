<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\UpdateAssetCatalogAction;
use App\Modules\InventoryModule\Livewire\Forms\LocationForm;
use App\Modules\InventoryModule\Models\AssetLocation;
use Livewire\Component;

class EditLocation extends Component
{
    public AssetLocation $location;

    public LocationForm $form;

    public function mount(AssetLocation $location): void
    {
        $this->authorize('update', $location);
        $this->location = $location;
        $this->form->fill([
            'id' => $location->id,
            'code' => $location->code,
            'name' => $location->name,
            'location_type' => $location->location_type->value,
            'description' => $location->description,
            'parent_id' => $location->parent_id,
        ]);
    }

    public function save(): void
    {
        $this->authorize('update', $this->location);

        $this->form->validate();

        (new UpdateAssetCatalogAction)->updateLocation($this->location, [
            'code' => $this->form->code,
            'name' => $this->form->name,
            'location_type' => $this->form->location_type,
            'description' => $this->form->description,
            'parent_id' => $this->form->parent_id,
        ]);

        session()->flash('success', 'Ubicación actualizada exitosamente.');

        $this->redirectRoute('inventory.locations.index', navigate: true);
    }

    public function toggle(): void
    {
        $this->authorize('update', $this->location);

        $action = new UpdateAssetCatalogAction;
        $this->location = $action->setActive($this->location, ! $this->location->is_active, "la ubicación {$this->location->code}");

        session()->flash('success', $this->location->is_active ? 'Ubicación activada.' : 'Ubicación desactivada.');
    }

    public function render()
    {
        return view('inventory::livewire.edit-location', [
            'parents' => AssetLocation::query()->where('is_active', true)->where('id', '!=', $this->location->id)->orderBy('name')->get(),
        ]);
    }
}
