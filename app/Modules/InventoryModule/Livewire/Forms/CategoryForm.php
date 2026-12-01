<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Illuminate\Validation\Rule;
use Livewire\Form;

class CategoryForm extends Form
{
    public ?int $id = null;

    public string $code = '';

    public string $name = '';

    public ?string $description = null;

    public ?int $parent_id = null;

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('asset_categories', 'code')->ignore($this->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'integer', 'exists:asset_categories,id'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'code' => 'código',
            'name' => 'nombre',
            'description' => 'descripción',
            'parent_id' => 'categoría padre',
        ];
    }
}
