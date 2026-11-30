<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class MaintenanceCloseForm extends Form
{
    public string $result_status = 'assigned';

    public string $condition_at_close = 'good';

    public ?string $labor_cost = null;

    public ?string $materials_cost = null;

    public ?string $external_cost = null;

    public ?string $comments = null;

    public function rules(): array
    {
        return [
            'result_status' => ['required', 'string', 'in:available,assigned,damaged,retired'],
            'condition_at_close' => ['required', 'string', 'in:new,good,fair,poor,unserviceable'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'materials_cost' => ['nullable', 'numeric', 'min:0'],
            'external_cost' => ['nullable', 'numeric', 'min:0'],
            'comments' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'result_status' => 'estado resultante',
            'condition_at_close' => 'condición final',
            'labor_cost' => 'mano de obra',
            'materials_cost' => 'materiales',
            'external_cost' => 'servicios externos',
            'comments' => 'comentarios',
        ];
    }
}
