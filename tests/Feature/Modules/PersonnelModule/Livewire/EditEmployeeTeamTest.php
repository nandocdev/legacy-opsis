<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\PersonnelModule\Livewire;

use App\Modules\CoreModule\Models\User;
use App\Modules\GeoModule\Models\District;
use App\Modules\GeoModule\Models\Province;
use App\Modules\GeoModule\Models\Township;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Livewire\EditEmployee;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmploymentStatus;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo(['employees.edit.all', 'teams.members.manage']);
    $this->actingAs($this->user);

    $this->employmentStatus = EmploymentStatus::create(['name' => 'Activo']);
    $this->directorate = Directorate::create(['name' => 'Dirección General']);
    $this->department = Department::create(['name' => 'Operaciones', 'directorate_id' => $this->directorate->id]);
    $this->position = Position::create(['name' => 'Agente', 'position_code' => 'AGT', 'department_id' => $this->department->id]);
    $this->province = Province::create(['name' => 'Panamá']);
    $this->district = District::create(['name' => 'Distrito Central', 'province_id' => $this->province->id]);
    $this->township = Township::create(['name' => 'Ciudad', 'district_id' => $this->district->id]);
});

function makeEmployee(array $overrides = []): Employee
{
    return Employee::create(array_merge([
        'employee_number' => 'EMP'.fake()->unique()->numerify('###'),
        'username' => fake()->unique()->userName(),
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => fake()->unique()->safeEmail(),
        'birth_date' => '1990-01-01',
        'hire_date' => now()->toDateString(),
        'department_id' => test()->department->id,
        'position_id' => test()->position->id,
        'employment_status_id' => test()->employmentStatus->id,
        'township_id' => test()->township->id,
    ], $overrides));
}

it('shows the current team as read-only with a link to manage teams', function () {
    $team = Team::factory()->create(['name' => 'Equipo Norte']);
    $employee = makeEmployee(['user_id' => $this->user->id]);
    TeamMember::create([
        'employee_id' => $employee->id,
        'team_id' => $team->id,
        'is_active' => true,
        'joined_at' => now()->toDateString(),
    ]);
    $employee->update(['team_id' => $team->id]);

    Livewire::test(EditEmployee::class, ['employee' => $employee])
        ->assertSee('Equipo Norte')
        ->assertSee('Gestionar equipo');
});

it('blocks manual parent_id changes when the employee has an active membership', function () {
    $team = Team::factory()->create();
    $employee = makeEmployee(['user_id' => $this->user->id]);
    $intruder = makeEmployee();
    TeamMember::create([
        'employee_id' => $employee->id,
        'team_id' => $team->id,
        'is_active' => true,
        'joined_at' => now()->toDateString(),
    ]);
    $employee->update(['team_id' => $team->id, 'parent_id' => null]);

    Livewire::test(EditEmployee::class, ['employee' => $employee])
        ->set('form.parent_id', $intruder->id)
        ->call('update')
        ->assertHasErrors(['form.parent_id']);

    expect($employee->refresh()->parent_id)->toBeNull()
        ->and(TeamMember::where('employee_id', $employee->id)->where('is_active', true)->count())->toBe(1)
        ->and(TeamMember::where('employee_id', $employee->id)->where('is_active', true)->first()->team_id)->toBe($team->id);
});

it('allows manual parent_id changes when the employee has no membership', function () {
    $supervisor = makeEmployee();
    $employee = makeEmployee(['user_id' => $this->user->id]);

    Livewire::test(EditEmployee::class, ['employee' => $employee])
        ->set('form.employee_number', 'EMP900')
        ->set('form.username', 'unique900')
        ->set('form.email', 'unique900@example.com')
        ->set('form.user_id', $this->user->id)
        ->set('form.parent_id', $supervisor->id)
        ->call('update')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect($employee->refresh()->parent_id)->toBe($supervisor->id)
        ->and(TeamMember::where('employee_id', $employee->id)->count())->toBe(0);
});
