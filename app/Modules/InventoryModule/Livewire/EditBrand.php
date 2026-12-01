<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\UpdateAssetCatalogAction;
use App\Modules\InventoryModule\Livewire\Forms\BrandForm;
use App\Modules\InventoryModule\Models\AssetBrand;
use Livewire\Component;

class EditBrand extends Component
{
    public AssetBrand $brand;

    public BrandForm $form;

    public function mount(AssetBrand $brand): void
    {
        $this->authorize('update', $brand);
        $this->brand = $brand;
        $this->form->fill([
            'id' => $brand->id,
            'name' => $brand->name,
            'description' => $brand->description,
        ]);
    }

    public function save(): void
    {
        $this->authorize('update', $this->brand);

        $this->form->validate();

        (new UpdateAssetCatalogAction)->updateBrand($this->brand, [
            'name' => $this->form->name,
            'description' => $this->form->description,
        ]);

        session()->flash('success', 'Marca actualizada exitosamente.');

        $this->redirectRoute('inventory.brands.index', navigate: true);
    }

    public function toggle(): void
    {
        $this->authorize('update', $this->brand);

        $action = new UpdateAssetCatalogAction;
        $this->brand = $action->setActive($this->brand, ! $this->brand->is_active, "la marca {$this->brand->name}");

        session()->flash('success', $this->brand->is_active ? 'Marca activada.' : 'Marca desactivada.');
    }

    public function render()
    {
        return view('inventory::livewire.edit-brand');
    }
}
