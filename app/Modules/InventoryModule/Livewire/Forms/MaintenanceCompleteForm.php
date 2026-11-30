<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class MaintenanceCompleteForm extends Form
{
    public string $work_performed = '';

    public string $result = 'repaired_operational';

    public string $condition_at_completion = 'good';

    public ?string $spare_parts_used = null;

    public ?string $labor_cost = null;

    public ?string $materials_cost = null;

    public ?string $external_cost = null;

    public function rules(): array
    {
        return [
            'work_performed' => ['required', 'string', 'min:10', 'max:5000'],
            'result' => ['required', 'string', 'in:repaired_operational,repaired_restricted,irreparable,requires_followup'],
            'condition_at_completion' => ['required', 'string', 'in:new,good,fair,poor,unserviceable'],
            'spare_parts_used' => ['nullable', 'string', 'max:5000'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'materials_cost' => ['nullable', 'numeric', 'min:0'],
            'external_cost' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'work_performed' => 'trabajo realizado',
            'result' => 'resultado técnico',
            'condition_at_completion' => 'condición al completar',
            'spare_parts_used' => 'repuestos utilizados',
            'labor_cost' => 'mano de obra',
            'materials_cost' => 'materiales',
            'external_cost' => 'servicios externos',
        ];
    }
}
