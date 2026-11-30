<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class ResolveItemForm extends Form
{
    public string $resolution_status = 'resolved';

    public string $corrective_action = '';

    public ?string $corrective_reference_type = null;

    public ?int $corrective_reference_id = null;

    public ?string $resolution_notes = null;

    public function rules(): array
    {
        return [
            'resolution_status' => ['required', 'string', 'in:resolved,dismissed'],
            'corrective_action' => ['required', 'string', 'min:5', 'max:2000'],
            'corrective_reference_type' => ['nullable', 'string', 'in:transfer,maintenance,assignment,disposal,other'],
            'corrective_reference_id' => ['nullable', 'integer', 'min:1'],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'resolution_status' => 'estado de resolución',
            'corrective_action' => 'acción correctiva',
            'corrective_reference_type' => 'tipo de referencia',
            'corrective_reference_id' => 'referencia',
            'resolution_notes' => 'notas',
        ];
    }
}
