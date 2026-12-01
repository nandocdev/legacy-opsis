<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\UpdateAssetCatalogAction;
use App\Modules\InventoryModule\Livewire\Forms\CategoryForm;
use App\Modules\InventoryModule\Models\AssetCategory;
use Livewire\Component;

class EditCategory extends Component
{
    public AssetCategory $category;

    public CategoryForm $form;

    public function mount(AssetCategory $category): void
    {
        $this->authorize('update', $category);
        $this->category = $category;
        $this->form->fill([
            'id' => $category->id,
            'code' => $category->code,
            'name' => $category->name,
            'description' => $category->description,
            'parent_id' => $category->parent_id,
        ]);
    }

    public function save(): void
    {
        $this->authorize('update', $this->category);

        $this->form->validate();

        (new UpdateAssetCatalogAction)->updateCategory($this->category, [
            'code' => $this->form->code,
            'name' => $this->form->name,
            'description' => $this->form->description,
            'parent_id' => $this->form->parent_id,
        ]);

        session()->flash('success', 'Categoría actualizada exitosamente.');

        $this->redirectRoute('inventory.categories.index', navigate: true);
    }

    public function toggle(): void
    {
        $this->authorize('update', $this->category);

        $action = new UpdateAssetCatalogAction;
        $this->category = $action->setActive($this->category, ! $this->category->is_active, "la categoría {$this->category->code}");

        session()->flash('success', $this->category->is_active ? 'Categoría activada.' : 'Categoría desactivada.');
    }

    public function render()
    {
        return view('inventory::livewire.edit-category', [
            'parents' => AssetCategory::query()->where('is_active', true)->where('id', '!=', $this->category->id)->orderBy('name')->get(),
        ]);
    }
}
