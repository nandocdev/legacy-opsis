<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class MaintenanceScheduleForm extends Form
{
    public ?string $scheduled_at = null;

    public function rules(): array
    {
        return [
            'scheduled_at' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    public function validationAttributes(): array
    {
        return ['scheduled_at' => 'fecha programada'];
    }
}
