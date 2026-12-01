<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Illuminate\Validation\Rule;
use Livewire\Form;

class BrandForm extends Form
{
    public ?int $id = null;

    public string $name = '';

    public ?string $description = null;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('asset_brands', 'name')->ignore($this->id)],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
        ];
    }
}
