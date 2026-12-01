<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class AssignmentForm extends Form
{
    public ?int $asset_id = null;

    public string $custodian_type = 'employee';

    public ?int $custodian_employee_id = null;

    public ?int $custodian_unit_id = null;

    public ?int $organizational_unit_id = null;

    public ?int $location_id = null;

    public ?int $received_by = null;

    public ?string $observations = null;

    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'custodian_type' => ['required', 'string', 'in:employee,organizational_unit'],
            'custodian_employee_id' => ['required_if:custodian_type,employee', 'prohibited_if:custodian_type,organizational_unit', 'nullable', 'integer', 'exists:employees,id'],
            'custodian_unit_id' => ['required_if:custodian_type,organizational_unit', 'nullable', 'prohibited_if:custodian_type,employee', 'integer', 'exists:organizational_units,id'],
            'organizational_unit_id' => ['required', 'integer', 'exists:organizational_units,id'],
            'location_id' => ['required', 'integer', 'exists:asset_locations,id'],
            'received_by' => ['nullable', 'integer', 'exists:users,id'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'asset_id' => 'bien',
            'custodian_type' => 'tipo de custodio',
            'custodian_employee_id' => 'empleado custodio',
            'custodian_unit_id' => 'unidad custodia',
            'organizational_unit_id' => 'unidad organizativa',
            'location_id' => 'ubicación',
            'received_by' => 'receptor',
            'observations' => 'observaciones',
        ];
    }
}
