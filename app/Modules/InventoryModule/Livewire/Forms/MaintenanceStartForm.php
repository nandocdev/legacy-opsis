<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class MaintenanceStartForm extends Form
{
    public ?int $technician_user_id = null;

    public ?string $provider_name = null;

    public function rules(): array
    {
        return [
            'technician_user_id' => ['required_without:provider_name', 'nullable', 'integer', 'exists:users,id'],
            'provider_name' => ['required_without:technician_user_id', 'nullable', 'string', 'max:255'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'technician_user_id' => 'técnico responsable',
            'provider_name' => 'proveedor',
        ];
    }
}
