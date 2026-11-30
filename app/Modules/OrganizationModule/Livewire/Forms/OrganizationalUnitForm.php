<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Livewire\Forms;

use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use Illuminate\Validation\Rule;
use Livewire\Form;

class OrganizationalUnitForm extends Form
{
    public ?int $parent_id = null;

    public string $code = '';

    public string $name = '';

    public string $acronym = '';

    public string $type = OrganizationalUnitType::Unit->value;

    public string $description = '';

    public int $sort_order = 0;

    public bool $is_active = true;

    public ?int $responsible_employee_id = null;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'acronym' => ['nullable', 'string', 'max:20'],
            'type' => ['required', 'string', Rule::in(array_column(OrganizationalUnitType::cases(), 'value'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['integer', 'min:0'],
            'is_active' => ['boolean'],
            'responsible_employee_id' => ['nullable', 'integer'],
        ];
    }
}
