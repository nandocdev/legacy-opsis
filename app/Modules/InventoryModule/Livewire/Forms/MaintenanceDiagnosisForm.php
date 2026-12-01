<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class MaintenanceDiagnosisForm extends Form
{
    public string $diagnosis = '';

    public ?bool $is_repairable = null;

    public ?bool $requires_parts = null;

    public ?string $recommendations = null;

    public function rules(): array
    {
        return [
            'diagnosis' => ['required', 'string', 'min:10', 'max:5000'],
            'is_repairable' => ['nullable', 'boolean'],
            'requires_parts' => ['nullable', 'boolean'],
            'recommendations' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'diagnosis' => 'diagnóstico',
            'is_repairable' => 'reparable',
            'requires_parts' => 'requiere repuestos',
            'recommendations' => 'recomendaciones',
        ];
    }
}
