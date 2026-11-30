<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class AuditForm extends Form
{
    public string $name = '';

    public ?string $description = null;

    public string $scope_type = 'unit';

    public ?int $scope_unit_id = null;

    public ?int $scope_location_id = null;

    public ?string $asset_codes = null;

    public ?string $scheduled_at = null;

    public ?int $responsible_user_id = null;

    public ?string $observations = null;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'scope_type' => ['required', 'string', 'in:all,unit,location,selection'],
            'scope_unit_id' => ['required_if:scope_type,unit', 'nullable', 'integer', 'exists:organizational_units,id'],
            'scope_location_id' => ['required_if:scope_type,location', 'nullable', 'integer', 'exists:asset_locations,id'],
            'asset_codes' => ['required_if:scope_type,selection', 'nullable', 'string', 'max:10000'],
            'scheduled_at' => ['nullable', 'date', 'after_or_equal:today'],
            'responsible_user_id' => ['required', 'integer', 'exists:users,id'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'scope_type' => 'alcance',
            'scope_unit_id' => 'unidad de alcance',
            'scope_location_id' => 'ubicación de alcance',
            'asset_codes' => 'códigos de activos',
            'scheduled_at' => 'fecha programada',
            'responsible_user_id' => 'responsable',
            'observations' => 'observaciones',
        ];
    }

    /** @return array<string> */
    public function parsedAssetCodes(): array
    {
        if ($this->asset_codes === null || trim($this->asset_codes) === '') {
            return [];
        }

        $codes = [];
        foreach (preg_split('/[\s,]+/', trim($this->asset_codes)) as $part) {
            $part = trim((string) $part);
            if ($part !== '') {
                $codes[] = $part;
            }
        }

        return array_values(array_unique($codes));
    }
}
