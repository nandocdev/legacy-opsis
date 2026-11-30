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
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Modules\WfmModule\Actions\AssignIntradayActivityAction;
use App\Modules\WfmModule\Actions\AssignTeamWeeklyScheduleAction;
use App\Modules\WfmModule\DTOs\IntradayActivityDTO;
use App\Modules\WfmModule\Livewire\LeaveManagement;
use App\Modules\WfmModule\Livewire\ManageIntradayActivities;
use App\Modules\WfmModule\Livewire\ManagerApprovals;
use App\Modules\WfmModule\Livewire\ManageScheduleExceptions;
use App\Modules\WfmModule\Livewire\SwapManagement;
use App\Modules\WfmModule\Livewire\TeamWeeklyPlanning;
use App\Modules\WfmModule\Livewire\WfmSwapApprovals;
use App\Modules\WfmModule\Models\ActivityType;
use App\Modules\WfmModule\Models\ApprovedIntradayPeriod;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\ScheduledActivityDefinition;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Modules\WfmModule\Models\TemporalAssignment;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Services\ShiftSwapService;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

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

it('F2.1: AssignTeamWeeklyScheduleAction y TeamWeeklyPlanning validan alcance organizacional sobre Team', function () {
    Permission::firstOrCreate(['name' => 'schedules.manage', 'guard_name' => 'web']);

    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F21-UA',
        'name' => 'Unidad F21 A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F21-UB',
        'name' => 'Unidad F21 B',
        'type' => 'unit',
    ]));

    $teamA = Team::create(['name' => 'Team F21 A', 'is_active' => true]);
    $teamB = Team::create(['name' => 'Team F21 B', 'is_active' => true]);

    $empA = Employee::factory()->create(['is_active' => true]);
    TeamMember::create(['team_id' => $teamA->id, 'employee_id' => $empA->id, 'joined_at' => now()->toDateString(), 'is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empA->id,
        organizationalUnitId: $unitA->id,
        validFrom: now()->toDateString(),
    ));

    $week = WeeklySchedule::create([
        'week_start_date' => now()->startOfWeek()->toDateString(),
        'week_end_date' => now()->endOfWeek()->toDateString(),
        'status' => 'draft',
    ]);
    $schedule = Schedule::create([
        'name' => 'Turno F21',
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'total_minutes' => 480,
        'lunch_minutes' => 45,
        'break_minutes' => 15,
        'allowed_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
    ]);

    $scopedUser = User::factory()->create(['is_active' => true]);
    $scopedUser->givePermissionTo('schedules.manage');
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedUser->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($scopedUser);

    // Equipo fuera de alcance -> 403 en Action y en Livewire mount
    expect(fn () => app(AssignTeamWeeklyScheduleAction::class)->execute($week->id, $teamB->id, $schedule->id))
        ->toThrow(HttpException::class);

    Livewire::test(TeamWeeklyPlanning::class, ['week' => $week, 'team' => $teamB])
        ->assertForbidden();

    // Equipo dentro de alcance -> permitido
    app(AssignTeamWeeklyScheduleAction::class)->execute($week->id, $teamA->id, $schedule->id);
    Livewire::test(TeamWeeklyPlanning::class, ['week' => $week, 'team' => $teamA])
        ->assertOk();
});

it('F2.2: AssignIntradayActivityAction valida membresía operativa en team_members y alcance organizacional', function () {
    Permission::firstOrCreate(['name' => 'wfm.intraday.periods.manage', 'guard_name' => 'web']);

    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F22-UA',
        'name' => 'Unidad F22 A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F22-UB',
        'name' => 'Unidad F22 B',
        'type' => 'unit',
    ]));

    $teamA = Team::create(['name' => 'Team F22 A', 'organizational_unit_id' => $unitA->id, 'is_active' => true]);

    $actType = ActivityType::create(['name' => 'Coaching F22', 'code' => 'COACH-F22', 'is_paid' => true, 'is_active' => true]);
    $def = ScheduledActivityDefinition::create([
        'name' => 'Coaching 30m',
        'activity_type_id' => $actType->id,
        'default_duration_minutes' => 30,
        'is_active' => true,
    ]);

    $period = ApprovedIntradayPeriod::create([
        'team_id' => $teamA->id,
        'activity_definition_id' => $def->id,
        'date' => now()->toDateString(),
        'start_time' => '09:00',
        'end_time' => '11:00',
        'max_slots' => 5,
    ]);

    // Empleado sin team_id legacy, pero con membresía en team_members y adscripción en unitA vs empleado fuera de alcance en unitB
    $empIn = Employee::factory()->create(['team_id' => null, 'is_active' => true]);
    TeamMember::create(['team_id' => $teamA->id, 'employee_id' => $empIn->id, 'joined_at' => now()->toDateString(), 'is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empIn->id,
        organizationalUnitId: $unitA->id,
        validFrom: now()->toDateString(),
    ));

    $empOut = Employee::factory()->create(['team_id' => $teamA->id, 'is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empOut->id,
        organizationalUnitId: $unitB->id,
        validFrom: now()->toDateString(),
    ));

    $coordUser = User::factory()->create(['is_active' => true]);
    UserOrganizationalScope::query()->create([
        'user_id' => $coordUser->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($coordUser);

    $result = app(AssignIntradayActivityAction::class)->execute(new IntradayActivityDTO(
        employee_ids: [$empIn->id, $empOut->id],
        activity_definition_id: $def->id,
        date: now()->toDateString(),
        start_time: '09:30',
        end_time: '10:00',
        approved_period_id: $period->id,
    ));

    expect($result)->toHaveCount(1)
        ->and($result[0]->employee_id)->toBe($empIn->id);

    Livewire::test(ManageIntradayActivities::class)->assertOk();
});

it('F2.3: SwapManagement y WfmSwapApprovals filtran por alcance organizacional y nunca exponen global sin allowsAll', function () {
    Permission::firstOrCreate(['name' => 'wfm.swaps.manage', 'guard_name' => 'web']);

    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F23-UA',
        'name' => 'Unidad F23 A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F23-UB',
        'name' => 'Unidad F23 B',
        'type' => 'unit',
    ]));

    $reqAUser = User::factory()->create(['is_active' => true]);
    $reqAEmp = Employee::factory()->create(['user_id' => $reqAUser->id, 'first_name' => 'ReqUnitA', 'is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $reqAEmp->id,
        organizationalUnitId: $unitA->id,
        validFrom: now()->toDateString(),
    ));
    $recAUser = User::factory()->create(['is_active' => true]);
    Employee::factory()->create(['user_id' => $recAUser->id, 'is_active' => true]);

    $reqBUser = User::factory()->create(['is_active' => true]);
    $reqBEmp = Employee::factory()->create(['user_id' => $reqBUser->id, 'first_name' => 'ReqUnitB', 'is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $reqBEmp->id,
        organizationalUnitId: $unitB->id,
        validFrom: now()->toDateString(),
    ));
    $recBUser = User::factory()->create(['is_active' => true]);
    Employee::factory()->create(['user_id' => $recBUser->id, 'is_active' => true]);

    ShiftSwapRequest::create([
        'requester_id' => $reqAUser->id,
        'recipient_id' => $recAUser->id,
        'start_date' => now()->addDays(2)->toDateString(),
        'end_date' => now()->addDays(2)->toDateString(),
        'reason' => 'Swap Unit A',
        'status' => 'accepted',
    ]);
    ShiftSwapRequest::create([
        'requester_id' => $reqBUser->id,
        'recipient_id' => $recBUser->id,
        'start_date' => now()->addDays(3)->toDateString(),
        'end_date' => now()->addDays(3)->toDateString(),
        'reason' => 'Swap Unit B',
        'status' => 'accepted',
    ]);

    // Usuario con permiso wfm.swaps.manage y scope SOLO en unitA -> ve ReqUnitA pero NO ReqUnitB
    $scopedManager = User::factory()->create(['is_active' => true]);
    $scopedManager->givePermissionTo('wfm.swaps.manage');
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedManager->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($scopedManager);

    Livewire::test(WfmSwapApprovals::class)
        ->assertSee('ReqUnitA')
        ->assertDontSee('ReqUnitB');

    Livewire::test(SwapManagement::class)
        ->call('setTab', 'pending')
        ->assertSee('ReqUnitA')
        ->assertDontSee('ReqUnitB');
});
