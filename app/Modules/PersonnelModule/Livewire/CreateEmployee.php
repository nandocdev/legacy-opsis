<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Livewire;

use App\Modules\CoreModule\Models\User;
use App\Modules\GeoModule\Models\District;
use App\Modules\GeoModule\Models\Province;
use App\Modules\GeoModule\Models\Township;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Actions\CreateEmployeeAction;
use App\Modules\PersonnelModule\DTOs\CreateEmployeeDTO;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Livewire\Forms\EmployeeForm;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmploymentStatus;
use Livewire\Component;

class CreateEmployee extends Component
{
    public EmployeeForm $form;

    public ?int $province_id = null;

    public ?int $district_id = null;

    public function updated($property, $value): void
    {
        if ($property !== 'form.user_id') {
            return;
        }

        $user = $value ? User::find($value) : null;

        if (! $user) {
            return;
        }

        $nameParts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
        $firstName = array_shift($nameParts) ?? '';
        $lastName = implode(' ', $nameParts);

        $username = str((string) str((string) $user->email)->before('@'))
            ->lower()
            ->replaceMatches('/[^a-z0-9._-]/', '')
            ->toString();

        $this->form->username = $username !== '' ? $username : str((string) $user->name)->slug('.')->toString();
        $this->form->first_name = $firstName;
        $this->form->last_name = $lastName;
        $this->form->email = (string) $user->email;
    }

    public function updatedProvinceId(): void
    {
        $this->district_id = null;
        $this->form->township_id = null;
    }

    public function updatedDistrictId(): void
    {
        $this->form->township_id = null;
    }

    public function getSelectOptionsProperty(): array
    {
        return [
            'provinces' => Province::orderBy('name')->pluck('name', 'id'),
            'districts' => $this->province_id
                ? District::where('province_id', $this->province_id)->orderBy('name')->pluck('name', 'id')
                : collect(),
            'townships' => $this->district_id
                ? Township::where('district_id', $this->district_id)->orderBy('name')->pluck('name', 'id')
                : collect(),
            'departments' => Department::orderBy('name')->pluck('name', 'id'),
            'organizational_units' => OrganizationalUnit::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'positions' => Position::orderBy('name')->pluck('name', 'id'),
            'employment_statuses' => EmploymentStatus::orderBy('name')->pluck('name', 'id'),
            'employees' => Employee::where('is_manager', true)
                ->orderBy('last_name')->orderBy('first_name')
                ->limit(200)
                ->get(['id', 'first_name', 'last_name'])
                ->pluck(fn ($e) => "{$e->first_name} {$e->last_name}", 'id'),
            'users' => User::doesntHave('employee')->orderBy('name')->limit(200)->pluck('name', 'id'),
        ];
    }

    public function save(): void
    {
        $this->authorize('create', Employee::class);

        $this->form->validate();

        $canEditSalary = auth()->user()?->can('salary.edit') ?? false;

        $dto = new CreateEmployeeDTO(
            employee_number: $this->form->employee_number,
            username: $this->form->username,
            first_name: $this->form->first_name,
            last_name: $this->form->last_name,
            email: $this->form->email,
            birth_date: $this->form->birth_date,
            gender: $this->form->gender?->value ?? null,
            blood_type: $this->form->blood_type,
            phone: $this->form->phone,
            mobile_phone: $this->form->mobile_phone,
            address: $this->form->address,
            township_id: $this->form->township_id,
            department_id: $this->form->department_id,
            position_id: $this->form->position_id,
            employment_status_id: $this->form->employment_status_id,
            parent_id: $this->form->parent_id,
            user_id: $this->form->user_id,
            hire_date: $this->form->hire_date,
            salary: $canEditSalary ? $this->form->salary : null,
            is_active: $this->form->is_active,
            is_manager: $this->form->is_manager,
            metadata: null,
            organizational_unit_id: $this->form->organizational_unit_id,
        );

        $action = app(CreateEmployeeAction::class);

        try {
            $employee = $action->execute($dto);
        } catch (PersonnelDomainException $e) {
            $this->addError('form.organizational_unit_id', $e->getMessage());

            return;
        }

        toast('Empleado creado correctamente.');
        $this->redirect(route('employees.show', $employee), navigate: true);
    }

    public function render()
    {
        return view('personnel::livewire.create-employee', [
            'selectOptions' => $this->selectOptions,
        ]);
    }
}
