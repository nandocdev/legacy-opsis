<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class MaintenanceReceiveForm extends Form
{
    public string $condition_at_receipt = 'good';

    public ?string $observations = null;

    public function rules(): array
    {
        return [
            'condition_at_receipt' => ['required', 'string', 'in:new,good,fair,poor,unserviceable'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'condition_at_receipt' => 'condición al recibir',
            'observations' => 'observaciones',
        ];
    }
}
