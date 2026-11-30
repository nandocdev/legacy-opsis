<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Livewire\LeaveManagement;
use App\Modules\WfmModule\Livewire\ManagerApprovals;
use App\Modules\WfmModule\Livewire\ManageScheduleExceptions;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\TemporalAssignment;
use App\Modules\WfmModule\Services\ShiftSwapService;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use Livewire\Livewire;

it('P2-1: WfmOrganizationalScopeService::resolveVisibleEmployeeIds incluye empleados de unidades activas cuando allowsAll es true', function () {
    Permission::firstOrCreate(['name' => 'schedules.view_all', 'guard_name' => 'web']);

    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P2-WFM-U1',
        'name' => 'Unidad WFM Global',
        'type' => 'unit',
    ]));

    $admin = User::factory()->create(['is_active' => true]);
    $admin->givePermissionTo('schedules.view_all');

    $employee = Employee::factory()->create(['is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $employee->id,
        organizationalUnitId: $unit->id,
        validFrom: now()->toDateString(),
    ));

    $visibleIds = app(WfmOrganizationalScopeService::class)
        ->resolveVisibleEmployeeIds((int) $admin->id, null, 'schedules.view_all');

    expect($visibleIds)->toContain($employee->id);
});

it('P2-2: ManageScheduleExceptions inicializa teamFilter con organizational_unit_id y no con legacy team_id', function () {
    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P2-EXC-U1',
        'name' => 'Unidad Excepciones',
        'type' => 'unit',
    ]));
    $legacyTeam = Team::create(['name' => 'Legacy Team P2', 'is_active' => true]);

    $user = User::factory()->create(['is_active' => true]);
    $employee = Employee::factory()->create([
        'user_id' => $user->id,
        'team_id' => $legacyTeam->id,
        'is_active' => true,
    ]);

    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $employee->id,
        organizationalUnitId: $unit->id,
        validFrom: now()->toDateString(),
    ));

    UserOrganizationalScope::query()->create([
        'user_id' => $user->id,
        'organizational_unit_id' => $unit->id,
        'include_descendants' => true,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($user);

    Livewire::test(ManageScheduleExceptions::class)
        ->assertSet('teamFilter', $unit->id);
});

it('P2-3: ManagerApprovals y LeaveManagement resuelven solicitudes por alcance organizacional sin requerir teams', function () {
    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P2-APP-U1',
        'name' => 'Unidad Aprobaciones',
        'type' => 'unit',
    ]));

    $managerUser = User::factory()->create(['is_active' => true]);
    $manager = Employee::factory()->create(['user_id' => $managerUser->id, 'team_id' => null, 'is_active' => true]);

    UserOrganizationalScope::query()->create([
        'user_id' => $managerUser->id,
        'organizational_unit_id' => $unit->id,
        'include_descendants' => false,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    $agent = Employee::factory()->create(['team_id' => null, 'is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $agent->id,
        organizationalUnitId: $unit->id,
        validFrom: now()->toDateString(),
    ));

    $leave = LeaveRequest::factory()->create([
        'employee_id' => $agent->id,
        'reason' => 'Prueba P2 alcance organizacional',
        'status' => 'pending',
    ]);

    $this->actingAs($managerUser);

    Livewire::test(ManagerApprovals::class)
        ->assertSee($agent->first_name);

    $component = Livewire::test(LeaveManagement::class);
    expect($component->instance()->canManage())->toBeTrue();
    expect($leave->fresh()->status)->toBe('pending');
});

it('P2-4: TemporalAssignment y ShiftSwapService resuelven Employee sin errores de import faltante', function () {
    $user = User::factory()->create(['is_active' => true]);
    Employee::factory()->create(['user_id' => $user->id, 'is_active' => true]);

    $relation = (new TemporalAssignment)->employee();
    expect($relation->getRelated())->toBeInstanceOf(Employee::class);

    expect(app(ShiftSwapService::class)->getPendingCountForUser((int) $user->id))->toBe(0);
});
