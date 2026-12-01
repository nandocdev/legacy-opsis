<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Illuminate\Validation\Rule;
use Livewire\Form;

class LocationForm extends Form
{
    public ?int $id = null;

    public string $code = '';

    public string $name = '';

    public string $location_type = 'office';

    public ?string $description = null;

    public ?int $parent_id = null;

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('asset_locations', 'code')->ignore($this->id)],
            'name' => ['required', 'string', 'max:150'],
            'location_type' => ['required', 'string', 'in:site,building,floor,office,room,warehouse,other'],
            'description' => ['nullable', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'integer', 'exists:asset_locations,id'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'code' => 'código',
            'name' => 'nombre',
            'location_type' => 'tipo de ubicación',
            'description' => 'descripción',
            'parent_id' => 'ubicación padre',
        ];
    }
}
