<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire\Forms;

use App\Modules\QualityModule\Enums\EvaluationAnswer;
use Livewire\Form;

final class EvaluationFormData extends Form
{
    public ?int $queue_id = null;

    public int $employee_id = 0;

    public ?int $call_record_id = null;

    public ?string $dtcall = null;

    public ?string $tmcall = null;

    public ?string $callobs = null;

    /** @var array<array{criteria_version_id: string, respuesta: string}> */
    public array $scores = [];

    /** @var array<int, bool> */
    public array $red_flags = [];

    public function rules(): array
    {
        return [
            'queue_id' => 'required|integer|exists:call_queues,id',
            'employee_id' => 'required|integer|exists:employees,id',
            'call_record_id' => 'nullable|integer|exists:call_records,id',
            'dtcall' => 'nullable|date|before_or_equal:today',
            'tmcall' => 'nullable|date_format:H:i',
            'callobs' => 'nullable|string|max:2500',
            'scores' => 'required|array|min:1',
            'scores.*.criteria_version_id' => 'required|string|exists:quality_criteria_versions,id',
            'scores.*.respuesta' => ['required', 'string', 'in:'.implode(',', EvaluationAnswer::values())],
            'red_flags' => 'nullable|array',
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'queue_id' => 'cola',
            'employee_id' => 'empleado',
            'dtcall' => 'fecha de llamada',
            'tmcall' => 'hora de llamada',
            'callobs' => 'observaciones',
            'scores' => 'puntajes',
            'scores.*.respuesta' => 'respuesta',
        ];
    }
}
