<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class AssetForm extends Form
{
    public ?int $category_id = null;

    public ?int $brand_id = null;

    public string $description = '';

    public ?string $model = null;

    public ?string $serial_number = null;

    public ?string $asset_number = null;

    public ?int $organizational_unit_id = null;

    public ?int $location_id = null;

    public string $status = 'available';

    public string $condition = 'good';

    public ?string $acquisition_date = null;

    public ?string $acquisition_value = null;

    public ?string $currency = null;

    public ?string $observations = null;

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:asset_categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:asset_brands,id'],
            'description' => ['required', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:150'],
            'serial_number' => ['nullable', 'string', 'max:150'],
            'asset_number' => ['nullable', 'string', 'max:100'],
            'organizational_unit_id' => ['required', 'integer', 'exists:organizational_units,id'],
            'location_id' => ['required', 'integer', 'exists:asset_locations,id'],
            'status' => ['required', 'string', 'in:available,assigned,in_maintenance,damaged,lost,retired'],
            'condition' => ['required', 'string', 'in:new,good,fair,poor,unserviceable'],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_value' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'category_id' => 'categoría',
            'brand_id' => 'marca',
            'description' => 'descripción',
            'organizational_unit_id' => 'unidad organizativa',
            'location_id' => 'ubicación',
            'status' => 'estado',
            'condition' => 'condición',
            'acquisition_date' => 'fecha de adquisición',
            'acquisition_value' => 'valor de adquisición',
        ];
    }
}
