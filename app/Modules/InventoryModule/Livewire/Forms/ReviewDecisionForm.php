<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class ReviewDecisionForm extends Form
{
    public string $action = '';

    public ?string $comments = null;

    public ?string $reason = null;

    public function rules(): array
    {
        return [
            'action' => ['required', 'string', 'in:approve,reject,cancel,complete,close,start'],
            'comments' => ['nullable', 'string', 'max:2000'],
            'reason' => ['required_if:action,reject', 'required_if:action,cancel', 'nullable', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'action' => 'acción',
            'comments' => 'comentarios',
            'reason' => 'motivo',
        ];
    }
}
