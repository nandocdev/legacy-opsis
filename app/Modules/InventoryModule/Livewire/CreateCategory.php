<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Livewire\Forms\CategoryForm;
use App\Modules\InventoryModule\Models\AssetCategory;
use Livewire\Component;

class CreateCategory extends Component
{
    public CategoryForm $form;

    public function mount(): void
    {
        $this->authorize('create', AssetCategory::class);
    }

    public function save(): void
    {
        $this->authorize('create', AssetCategory::class);

        $this->form->validate();

        (new CreateAssetCatalogAction)->createCategory([
            'parent_id' => $this->form->parent_id,
            'code' => $this->form->code,
            'name' => $this->form->name,
            'description' => $this->form->description,
        ]);

        session()->flash('success', 'Categoría creada exitosamente.');

        $this->redirectRoute('inventory.categories.index', navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.create-category', [
            'parents' => AssetCategory::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
