<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class MaintenanceCancelForm extends Form
{
    public string $cancellation_reason = '';

    public ?string $resolution_status = null;

    public ?string $resolution_condition = null;

    public function rules(): array
    {
        return [
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:2000'],
            'resolution_status' => ['nullable', 'string', 'in:available,assigned,damaged,retired'],
            'resolution_condition' => ['nullable', 'string', 'in:new,good,fair,poor,unserviceable'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'cancellation_reason' => 'motivo de cancelación',
            'resolution_status' => 'estado de resolución',
            'resolution_condition' => 'condición de resolución',
        ];
    }
}
