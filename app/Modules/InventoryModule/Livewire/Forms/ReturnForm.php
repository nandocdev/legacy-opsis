<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class ReturnForm extends Form
{
    public string $condition_at_return = 'good';

    public string $result_status = 'available';

    public ?int $received_by = null;

    public ?string $end_reason = null;

    public ?string $observations = null;

    public function rules(): array
    {
        return [
            'condition_at_return' => ['required', 'string', 'in:new,good,fair,poor,unserviceable'],
            'result_status' => ['required', 'string', 'in:available,in_maintenance,damaged'],
            'received_by' => ['nullable', 'integer', 'exists:users,id'],
            'end_reason' => ['nullable', 'string', 'max:2000'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'condition_at_return' => 'condición de retorno',
            'result_status' => 'estado resultante',
            'received_by' => 'receptor',
            'end_reason' => 'motivo de cierre',
            'observations' => 'observaciones',
        ];
    }
}
