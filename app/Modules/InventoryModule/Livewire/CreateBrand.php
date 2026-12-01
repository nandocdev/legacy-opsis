<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Livewire\Forms\BrandForm;
use App\Modules\InventoryModule\Models\AssetBrand;
use Livewire\Component;

class CreateBrand extends Component
{
    public BrandForm $form;

    public function mount(): void
    {
        $this->authorize('create', AssetBrand::class);
    }

    public function save(): void
    {
        $this->authorize('create', AssetBrand::class);

        $this->form->validate();

        (new CreateAssetCatalogAction)->createBrand([
            'name' => $this->form->name,
            'description' => $this->form->description,
        ]);

        session()->flash('success', 'Marca creada exitosamente.');

        $this->redirectRoute('inventory.brands.index', navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.create-brand');
    }
}
