<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class DisposalAssessmentForm extends Form
{
    public string $assessment_notes = '';

    public string $assessment_recommendation = 'proceed';

    public function rules(): array
    {
        return [
            'assessment_notes' => ['required', 'string', 'min:10', 'max:5000'],
            'assessment_recommendation' => ['required', 'string', 'in:proceed,reject'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'assessment_notes' => 'notas de evaluación',
            'assessment_recommendation' => 'recomendación',
        ];
    }
}
