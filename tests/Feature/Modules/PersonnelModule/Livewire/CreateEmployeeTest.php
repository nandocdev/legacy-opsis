<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\PersonnelModule\Livewire;

use App\Modules\CoreModule\Models\User;
use App\Modules\GeoModule\Models\District;
use App\Modules\GeoModule\Models\Province;
use App\Modules\GeoModule\Models\Township;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Livewire\CreateEmployee;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmploymentStatus;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('employees.create');
    $this->actingAs($this->user);

    $this->employmentStatus = EmploymentStatus::create(['name' => 'Activo']);
    $this->directorate = Directorate::create(['name' => 'Dirección General']);
    $this->department = Department::create(['name' => 'Operaciones', 'directorate_id' => $this->directorate->id]);
    $this->position = Position::create(['name' => 'Agente', 'position_code' => 'AGT', 'department_id' => $this->department->id]);
    $this->province = Province::create(['name' => 'Panamá']);
    $this->district = District::create(['name' => 'Distrito Central', 'province_id' => $this->province->id]);
    $this->township = Township::create(['name' => 'Ciudad', 'district_id' => $this->district->id]);
    $this->unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'CEU-001',
        'name' => 'Unidad Altas UI',
        'type' => 'unit',
    ]));
});

it('renders the create employee form', function () {
    Livewire::test(CreateEmployee::class)
        ->assertStatus(200);
});

it('shades the minimum required fields to create an employee', function () {
    $component = Livewire::test(CreateEmployee::class);
    $html = $component->html();

    expect(substr_count($html, '!bg-sky-50'))->toBeGreaterThanOrEqual(12)
        ->and(strpos($html, 'form.user_id'))->toBeLessThan(strpos($html, 'form.username'))
        ->and($html)->toMatch('/<input(?=[^>]*wire:model="form\.username")(?=[^>]*\breadonly\b)[^>]*>/s');

    $component
        ->assertSee('Los campos sombreados son obligatorios para crear el empleado.')
        ->assertSee('Fecha de nacimiento *')
        ->assertSee('Unidad Organizacional *');
});

it('autocompleta username, nombre, apellido y email al seleccionar un usuario', function () {
    $selectedUser = User::factory()->create([
        'name' => 'Juan Carlos Pérez',
        'email' => 'juan.perez@empresa.com',
    ]);

    Livewire::test(CreateEmployee::class)
        ->set('form.user_id', $selectedUser->id)
        ->assertSet('form.username', 'juan.perez')
        ->assertSet('form.first_name', 'Juan')
        ->assertSet('form.last_name', 'Carlos Pérez')
        ->assertSet('form.email', 'juan.perez@empresa.com');
});

it('validates required fields', function () {
    Livewire::test(CreateEmployee::class)
        ->call('save')
        ->assertHasErrors([
            'form.employee_number' => 'required',
            'form.first_name' => 'required',
            'form.last_name' => 'required',
        ]);
});

it('creates an employee with valid data', function () {
    Livewire::test(CreateEmployee::class)
        ->set('form.user_id', $this->user->id)
        ->set('form.employee_number', 'EMP001')
        ->set('form.username', 'jdoe')
        ->set('form.first_name', 'John')
        ->set('form.last_name', 'Doe')
        ->set('form.email', 'john@example.com')
        ->set('form.birth_date', '1990-01-01')
        ->set('form.gender', 'M')
        ->set('form.hire_date', now()->toDateString())
        ->set('form.department_id', $this->department->id)
        ->set('form.organizational_unit_id', $this->unit->id)
        ->set('form.position_id', $this->position->id)
        ->set('form.employment_status_id', $this->employmentStatus->id)
        ->set('form.township_id', $this->township->id)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $this->assertDatabaseHas('employees', [
        'employee_number' => 'EMP001',
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);
});

it('rechaza el alta sin unidad organizacional con error de formulario', function () {
    Livewire::test(CreateEmployee::class)
        ->set('form.employee_number', 'EMP002')
        ->set('form.username', 'jdoe2')
        ->set('form.first_name', 'Jane')
        ->set('form.last_name', 'Doe')
        ->set('form.email', 'jane@example.com')
        ->set('form.birth_date', '1990-01-01')
        ->set('form.user_id', $this->user->id)
        ->set('form.hire_date', now()->toDateString())
        ->set('form.position_id', $this->position->id)
        ->set('form.employment_status_id', $this->employmentStatus->id)
        ->set('form.township_id', $this->township->id)
        ->call('save')
        ->assertHasErrors(['form.organizational_unit_id']);

    $this->assertDatabaseMissing('employees', [
        'employee_number' => 'EMP002',
    ]);
});

it('validates unique employee_number', function () {
    Employee::create([
        'employee_number' => 'EMP001',
        'username' => 'existing',
        'first_name' => 'Existing',
        'last_name' => 'User',
        'email' => 'existing@example.com',
        'birth_date' => '1990-01-01',
        'hire_date' => now()->toDateString(),
        'department_id' => $this->department->id,
        'position_id' => $this->position->id,
        'employment_status_id' => $this->employmentStatus->id,
        'township_id' => $this->township->id,
    ]);

    Livewire::test(CreateEmployee::class)
        ->set('form.employee_number', 'EMP001')
        ->set('form.username', 'jdoe2')
        ->set('form.first_name', 'John')
        ->set('form.last_name', 'Doe')
        ->set('form.email', 'john2@example.com')
        ->set('form.birth_date', '1990-01-01')
        ->set('form.gender', 'M')
        ->set('form.user_id', $this->user->id)
        ->set('form.hire_date', now()->toDateString())
        ->set('form.department_id', $this->department->id)
        ->set('form.organizational_unit_id', $this->unit->id)
        ->set('form.position_id', $this->position->id)
        ->set('form.employment_status_id', $this->employmentStatus->id)
        ->set('form.township_id', $this->township->id)
        ->call('save')
        ->assertHasErrors(['form.employee_number']);
});
