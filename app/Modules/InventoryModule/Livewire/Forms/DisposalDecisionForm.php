<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class DisposalDecisionForm extends Form
{
    public string $action = '';

    public ?string $reason = null;

    public ?string $comments = null;

    public function rules(): array
    {
        return [
            'action' => ['required', 'string', 'in:submit,start_review,approve,reject,execute,cancel'],
            'reason' => ['required_if:action,reject', 'required_if:action,cancel', 'nullable', 'string', 'min:5', 'max:2000'],
            'comments' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'action' => 'acción',
            'reason' => 'motivo',
            'comments' => 'comentarios',
        ];
    }
}
