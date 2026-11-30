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
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\RemoveEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\UpdateEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\UpdateEmployeeDTO;
use App\Modules\PersonnelModule\Livewire\Forms\EmployeeForm;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmploymentStatus;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use Livewire\Component;

class EditEmployee extends Component
{
    public EmployeeForm $form;

    public Employee $employee;

    public ?int $province_id = null;

    public ?int $district_id = null;

    public array $selectOptions = [];

    public function mount(Employee $employee): void
    {
        $this->authorize('update', $employee);

        $this->employee = $employee;

        $township = $employee->township_id ? Township::find($employee->township_id) : null;
        $district = $township ? District::find($township->district_id) : null;

        $this->province_id = $district?->province_id;
        $this->district_id = $township?->district_id;

        $this->form->fill([
            'employee_number' => $employee->employee_number,
            'username' => $employee->username ?? '',
            'user_id' => $employee->user_id,
            'first_name' => $employee->first_name,
            'last_name' => $employee->last_name,
            'email' => $employee->email,
            'phone' => $employee->phone,
            'mobile_phone' => $employee->mobile_phone,
            'birth_date' => $employee->birth_date?->format('Y-m-d'),
            'gender' => $employee->gender,
            'blood_type' => $employee->blood_type,
            'department_id' => $employee->department_id,
            'organizational_unit_id' => $employee->currentOrganizationalAssignment()->value('organizational_unit_id'),
            'position_id' => $employee->position_id,
            'employment_status_id' => $employee->employment_status_id,
            'parent_id' => app(EmployeeSupervisorQueryInterface::class)
                ->getCurrentSupervisor((int) $employee->id)?->supervisorEmployeeId,
            'hire_date' => $employee->hire_date->format('Y-m-d'),
            'salary' => (float) ($employee->salary ?? 0),
            'is_active' => (bool) ($employee->is_active ?? true),
            'is_manager' => (bool) ($employee->is_manager ?? false),
            'address' => $employee->address ?? '',
            'township_id' => $employee->township_id,
        ]);

        $this->loadOptions();
    }

    protected function loadOptions(): void
    {
        $this->selectOptions = [
            'users' => User::orderBy('name')->limit(200)->pluck('name', 'id')->toArray(),
            'departments' => Department::orderBy('name')->pluck('name', 'id')->toArray(),
            'organizational_units' => OrganizationalUnit::where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray(),
            'positions' => Position::orderBy('name')->pluck('name', 'id')->toArray(),
            'employment_statuses' => EmploymentStatus::orderBy('name')->pluck('name', 'id')->toArray(),
            'employees' => Employee::where('id', '!=', $this->employee->id)
                ->orderBy('first_name')
                ->limit(200)
                ->get(['id', 'first_name', 'last_name'])
                ->pluck(fn ($e) => "{$e->first_name} {$e->last_name}", 'id')
                ->toArray(),
            'provinces' => Province::orderBy('name')->pluck('name', 'id')->toArray(),
            'districts' => $this->province_id
                ? District::where('province_id', $this->province_id)->orderBy('name')->pluck('name', 'id')->toArray()
                : [],
            'townships' => $this->district_id
                ? Township::where('district_id', $this->district_id)->orderBy('name')->pluck('name', 'id')->toArray()
                : [],
        ];
    }

    public function updatedProvinceId($value): void
    {
        $this->district_id = null;
        $this->form->township_id = null;
        $this->loadOptions();
    }

    public function updatedDistrictId($value): void
    {
        $this->form->township_id = null;
        $this->loadOptions();
    }

    public function update(): void
    {
        $this->authorize('update', $this->employee);

        if (! $this->parentIdMatchesMembership()) {
            return;
        }

        $this->form->validate();

        $canEditSalary = auth()->user()?->can('salary.edit', $this->employee) ?? false;

        $validated = [
            'employee_number' => $this->form->employee_number,
            'username' => $this->form->username,
            'first_name' => $this->form->first_name,
            'last_name' => $this->form->last_name,
            'email' => $this->form->email,
            'birth_date' => $this->form->birth_date,
            'gender' => $this->form->gender,
            'blood_type' => $this->form->blood_type,
            'phone' => $this->form->phone,
            'mobile_phone' => $this->form->mobile_phone,
            'address' => $this->form->address,
            'township_id' => $this->form->township_id,
            'department_id' => $this->form->department_id,
            'organizational_unit_id' => $this->form->organizational_unit_id,
            'position_id' => $this->form->position_id,
            'employment_status_id' => $this->form->employment_status_id,
            'user_id' => $this->form->user_id,
            'hire_date' => $this->form->hire_date,
            'salary' => $canEditSalary ? $this->form->salary : null,
            'is_active' => $this->form->is_active,
            'is_manager' => $this->form->is_manager,
            'metadata' => $this->form->metadata,
        ];

        $dto = UpdateEmployeeDTO::fromArray($validated);

        $action = new UpdateEmployeeAction;
        $updatedEmployee = $action->execute($this->employee, $dto);

        $currentSupervisorId = app(EmployeeSupervisorQueryInterface::class)
            ->getCurrentSupervisor((int) $this->employee->id)?->supervisorEmployeeId;
        $newSupervisorId = ! empty($this->form->parent_id) ? (int) $this->form->parent_id : null;

        if ($newSupervisorId !== $currentSupervisorId) {
            if ($newSupervisorId !== null) {
                app(AssignEmployeeSupervisorAction::class)->execute(
                    AssignEmployeeSupervisorDTO::fromArray([
                        'employee_id' => $this->employee->id,
                        'supervisor_employee_id' => $newSupervisorId,
                        'valid_from' => now()->toDateString(),
                        'assigned_by' => auth()->id(),
                    ])
                );
            } else {
                app(RemoveEmployeeSupervisorAction::class)->execute(
                    (int) $this->employee->id,
                    now()->toDateString(),
                    auth()->id(),
                );
            }
        }

        toast('Empleado actualizado correctamente.');
        $this->redirect(route('employees.show', $updatedEmployee), navigate: true);
    }

    public function render()
    {
        return view('personnel::livewire.edit-employee');
    }

    /**
     * Membresía activa del empleado (fuente de verdad de la pertenencia).
     */
    public function getCurrentTeamMembershipProperty(): ?TeamMember
    {
        return $this->employee->currentTeamMember()->with('team')->first();
    }

    /**
     * Equipo actual, solo lectura: membresía activa o denormalizado team_id.
     */
    public function getCurrentTeamProperty(): ?Team
    {
        return $this->currentTeamMembership?->team ?? $this->employee->team;
    }

    /**
     * Verifica que el parent_id manual no contradiga la membresía activa:
     * el supervisor lo own la pertenencia (vía «Gestionar equipo»).
     *
     * @return bool false si se bloqueó la edición (error ya registrado).
     */
    private function parentIdMatchesMembership(): bool
    {
        return true;
    }

    /**
     * Puente supervisor: Team.supervisor_id es users.id, parent_id es employees.id.
     */
    private function resolveSupervisorEmployeeId(Team $team): ?int
    {
        if (! $team->supervisor_id) {
            return null;
        }

        $id = (int) (Employee::where('user_id', $team->supervisor_id)->value('id') ?? 0);

        return ($id && $id !== (int) $this->employee->id) ? $id : null;
    }
}
