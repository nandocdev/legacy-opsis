<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Livewire\Forms;

use Illuminate\Validation\Rule;
use Livewire\Form;

class PositionForm extends Form
{
    public ?int $positionId = null;

    public string $name = '';

    public string $position_code = '';

    public ?string $description = '';

    public ?int $department_id = null;

    public ?int $organizational_unit_id = null;

    public bool $is_active = true;

    /** @var string|int|null */
    public $salary = null;

    public function rules(): array
    {
        $uniqueRule = Rule::unique('positions', 'position_code')->ignore($this->positionId);

        return [
            'name' => ['required', 'string', 'max:255'],
            'position_code' => ['required', 'string', 'max:20', $uniqueRule],
            'description' => ['nullable', 'string', 'max:1000'],
            'organizational_unit_id' => ['required', 'integer', 'exists:organizational_units,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'is_active' => ['boolean'],
            'salary' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'name' => 'nombre',
            'position_code' => 'código de posición',
            'description' => 'descripción',
            'organizational_unit_id' => 'unidad organizacional',
            'department_id' => 'departamento',
            'is_active' => 'estado activo',
            'salary' => 'salario',
        ];
    }
}
