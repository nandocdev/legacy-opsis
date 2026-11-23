<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\AgentStateTransition;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\OperationsModule\Livewire\DailyReport;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Carbon\Carbon;
use Livewire\Livewire;

test('operator report renders queue rows for their own calls', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create([
        'user_id' => $user->id,
        'is_active' => true,
    ]);

    $queue = CallQueue::create(['name' => 'CSQ_RENDER_TEST', 'is_active' => true]);

    CallRecord::create([
        'cisco_call_id' => 'render-call-1',
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '8000-0001',
        'ivr_started_at' => Carbon::now()->startOfDay()->addHours(9),
        'talk_time' => 120,
        'hold_time' => 10,
        'work_time' => 30,
        'queue_time' => 10,
        'contact_disposition' => 2,
        'employee_id' => $employee->id,
    ]);

    $component = Livewire::actingAs($user)->test(DailyReport::class)
        ->assertOk()
        ->assertSee('CSQ_RENDER_TEST')
        ->assertSee('Atendidas');

    expect($component->viewData('operator')['calls_handled'])->toBe(1);
});

test('the daily report route renders for an authenticated employee', function () {
    $this->withoutVite();

    $user = User::factory()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('operations.daily-report'))
        ->assertOk()
        ->assertSee('Reporte Diario');
});

test('operator only sees their own daily report', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create([
        'user_id' => $user->id,
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($user)->test(DailyReport::class);

    $component->assertOk();

    expect($component->viewData('operator'))
        ->toBeArray()
        ->and($component->viewData('operator')['employee_id'])->toBe($employee->id);
});

test('operator cannot open the coordinator view for teams they do not supervise', function () {
    $user = User::factory()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'is_active' => true,
    ]);

    $foreignTeam = Team::factory()->create();
    Employee::factory()->create([
        'team_id' => $foreignTeam->id,
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($user)->test(DailyReport::class)
        ->call('switchView', 'coordinator')
        ->set('teamId', (string) $foreignTeam->id);

    $component->assertOk();

    expect($component->viewData('rows'))->toBeEmpty();
});

test('supervisor sees only the teams they manage', function () {
    $supervisorUser = User::factory()->create();
    $managedTeam = Team::factory()->create(['supervisor_id' => $supervisorUser->id]);
    $foreignTeam = Team::factory()->create();

    $supervisor = Employee::factory()->create([
        'user_id' => $supervisorUser->id,
        'team_id' => $managedTeam->id,
        'is_active' => true,
    ]);

    $teamMember = Employee::factory()->create([
        'team_id' => $managedTeam->id,
        'is_active' => true,
    ]);

    $foreignMember = Employee::factory()->create([
        'team_id' => $foreignTeam->id,
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($supervisorUser)->test(DailyReport::class)
        ->call('switchView', 'coordinator');

    $component->assertOk();

    $employeeIds = collect($component->viewData('rows'))->pluck('employee_id')->all();

    expect($employeeIds)->toContain($supervisor->id)
        ->and($employeeIds)->toContain($teamMember->id)
        ->and($employeeIds)->not->toContain($foreignMember->id);
});

test('supervisor sees employees who belonged to the team on the report date', function () {
    $supervisorUser = User::factory()->create();
    $managedTeam = Team::factory()->create(['supervisor_id' => $supervisorUser->id]);
    $currentTeam = Team::factory()->create();

    Employee::factory()->create([
        'user_id' => $supervisorUser->id,
        'team_id' => $managedTeam->id,
        'is_active' => true,
    ]);

    $transferredEmployee = Employee::factory()->create([
        'team_id' => $currentTeam->id,
        'is_active' => true,
    ]);

    TeamMember::create([
        'team_id' => $managedTeam->id,
        'employee_id' => $transferredEmployee->id,
        'joined_at' => now()->subMonth()->toDateString(),
        'left_at' => null,
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($supervisorUser)->test(DailyReport::class)
        ->call('switchView', 'coordinator');

    $component->assertOk();

    expect(collect($component->viewData('rows'))->pluck('employee_id')->all())
        ->toContain($transferredEmployee->id);
});

test('search and incident filters apply to the whole report scope', function () {
    $supervisorUser = User::factory()->create();
    $team = Team::factory()->create(['supervisor_id' => $supervisorUser->id]);

    Employee::factory()->create([
        'user_id' => $supervisorUser->id,
        'team_id' => $team->id,
        'first_name' => 'Zoe',
        'last_name' => 'Supervisora',
        'is_active' => true,
    ]);

    $selected = Employee::factory()->create([
        'team_id' => $team->id,
        'first_name' => 'Ana',
        'last_name' => 'Búsqueda',
        'is_active' => true,
    ]);

    $other = Employee::factory()->create([
        'team_id' => $team->id,
        'first_name' => 'Beto',
        'last_name' => 'Otro',
        'is_active' => true,
    ]);

    $week = WeeklySchedule::factory()->create([
        'week_start_date' => now()->startOfWeek()->toDateString(),
        'week_end_date' => now()->endOfWeek()->toDateString(),
        'status' => 'published',
    ]);

    foreach ([$selected, $other] as $employee) {
        WeeklyScheduleAssignment::factory()->create([
            'weekly_schedule_id' => $week->id,
            'employee_id' => $employee->id,
            'day_of_week' => now()->dayOfWeekIso,
        ]);
    }

    AgentStateTransition::create([
        'agent_login_id' => $selected->username,
        'employee_id' => $selected->id,
        'transition_time' => now()->startOfDay()->addHours(6),
        'agent_state' => 'READY',
        'duration' => 600,
    ]);

    $component = Livewire::actingAs($supervisorUser)->test(DailyReport::class)
        ->call('switchView', 'coordinator')
        ->set('search', 'Ana')
        ->set('onlyIncidents', false);

    $component->assertOk();
    expect($component->get('loadError'))->toBeNull();

    $rows = $component->viewData('rows');
    $summary = $component->viewData('summary');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['employee_id'])->toBe($selected->id)
        ->and($summary->operatorsTotal)->toBe(1);

    $component->set('search', '')->set('onlyIncidents', true);

    $rows = $component->viewData('rows');
    $summary = $component->viewData('summary');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['employee_id'])->toBe($other->id)
        ->and($summary->operatorsTotal)->toBe(1);
});

test('column sorting and pagination work over the visible rows', function () {
    $supervisorUser = User::factory()->create();
    $team = Team::factory()->create(['supervisor_id' => $supervisorUser->id]);

    Employee::factory()->create([
        'user_id' => $supervisorUser->id,
        'team_id' => $team->id,
        'is_active' => true,
    ]);

    for ($i = 1; $i <= 11; $i++) {
        Employee::factory()->create([
            'team_id' => $team->id,
            'first_name' => 'Operador'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'is_active' => true,
        ]);
    }

    $component = Livewire::actingAs($supervisorUser)->test(DailyReport::class)
        ->call('switchView', 'coordinator')
        ->set('perPage', 10);

    $component->assertOk();
    expect($component->get('loadError'))->toBeNull();

    expect($component->viewData('rows'))->toHaveCount(10)
        ->and($component->viewData('pagination')['total'])->toBe(12)
        ->and($component->viewData('pagination')['last_page'])->toBe(2);

    $component->call('gotoPage', 2);
    expect($component->viewData('rows'))->toHaveCount(2);

    $component->set('perPage', '50');
    expect($component->viewData('rows'))->toHaveCount(12);

    $component->call('sortBy', 'full_name');
    expect($component->get('sortField'))->toBe('full_name')
        ->and($component->get('sortDirection'))->toBe('desc');

    $component->call('sortBy', 'full_name');
    expect($component->get('sortDirection'))->toBe('asc');
});

test('operator detail can be expanded and focused from an incident', function () {
    $supervisorUser = User::factory()->create();
    $team = Team::factory()->create(['supervisor_id' => $supervisorUser->id]);
    $week = WeeklySchedule::factory()->create([
        'week_start_date' => now()->startOfWeek()->toDateString(),
        'week_end_date' => now()->endOfWeek()->toDateString(),
        'status' => 'published',
    ]);

    Employee::factory()->create([
        'user_id' => $supervisorUser->id,
        'team_id' => $team->id,
        'is_active' => true,
    ]);

    $lateEmployee = Employee::factory()->create([
        'team_id' => $team->id,
        'first_name' => 'Tarde',
        'last_name' => 'Llegada',
        'is_active' => true,
    ]);

    WeeklyScheduleAssignment::factory()->create([
        'weekly_schedule_id' => $week->id,
        'employee_id' => $lateEmployee->id,
        'day_of_week' => now()->dayOfWeekIso,
        'start_time' => '06:00:00',
        'end_time' => '14:00:00',
    ]);

    AgentStateTransition::create([
        'agent_login_id' => $lateEmployee->username,
        'employee_id' => $lateEmployee->id,
        'transition_time' => now()->startOfDay()->addHours(6)->addMinutes(30),
        'agent_state' => 'READY',
        'duration' => 600,
    ]);

    $component = Livewire::actingAs($supervisorUser)->test(DailyReport::class)
        ->call('switchView', 'coordinator');

    $component->assertOk();
    $summary = $component->viewData('summary');

    expect($summary->lateCount)->toBe(1)
        ->and($summary->lateRows[0]['employee_id'])->toBe($lateEmployee->id);

    $component->call('focusEmployee', $lateEmployee->id, $lateEmployee->username);

    expect($component->get('search'))->toBe($lateEmployee->username)
        ->and($component->get('expandedEmployeeId'))->toBe($lateEmployee->id)
        ->and($component->viewData('rows'))->toHaveCount(1);

    $component->call('toggleDetails', $lateEmployee->id);
    expect($component->get('expandedEmployeeId'))->toBeNull();
});

test('adherence and AHT are rendered as not evaluated when there is no data', function () {
    $supervisorUser = User::factory()->create();
    $team = Team::factory()->create(['supervisor_id' => $supervisorUser->id]);

    Employee::factory()->create([
        'user_id' => $supervisorUser->id,
        'team_id' => $team->id,
        'is_active' => true,
    ]);

    $operator = Employee::factory()->create([
        'team_id' => $team->id,
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($supervisorUser)->test(DailyReport::class)
        ->call('switchView', 'coordinator')
        ->set('search', $operator->username);

    $component->assertOk();

    $row = collect($component->viewData('rows'))->firstWhere('employee_id', $operator->id);

    expect($row)->not->toBeNull()
        ->and($row['adherence_pct'])->toBeNull()
        ->and($row['aht_seconds'])->toBeNull();

    $component->assertSee('Sin evaluar');
});

test('coordinator view renders charts, team comparison and queue analysis', function () {
    $supervisorUser = User::factory()->create();
    $team = Team::factory()->create(['supervisor_id' => $supervisorUser->id]);

    $supervisor = Employee::factory()->create([
        'user_id' => $supervisorUser->id,
        'team_id' => $team->id,
        'is_active' => true,
    ]);

    $operator = Employee::factory()->create([
        'team_id' => $team->id,
        'is_active' => true,
    ]);

    $queue = CallQueue::create(['name' => 'CSQ_ANALYSIS_TEST', 'is_active' => true]);

    CallRecord::create([
        'cisco_call_id' => 'analysis-call-1',
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '8100-0001',
        'ivr_started_at' => now()->startOfDay()->addHours(9),
        'talk_time' => 120,
        'hold_time' => 10,
        'work_time' => 30,
        'queue_time' => 10,
        'contact_disposition' => 2,
        'employee_id' => $operator->id,
    ]);

    AgentStateTransition::create([
        'agent_login_id' => $operator->username,
        'employee_id' => $operator->id,
        'transition_time' => now()->startOfDay()->addHours(9),
        'agent_state' => 'TALKING',
        'duration' => 600,
    ]);

    $component = Livewire::actingAs($supervisorUser)->test(DailyReport::class)
        ->call('switchView', 'coordinator')
        ->assertOk()
        ->assertSee('Volumen por hora')
        ->assertSee('Distribución de estados')
        ->assertSee('Comparación por equipo')
        ->assertSee('Carga por cola')
        ->assertSee('CSQ_ANALYSIS_TEST');

    expect($component->get('loadError'))->toBeNull()
        ->and($component->viewData('summary')->hourlyCalls['has_data'])->toBeTrue()
        ->and($component->viewData('summary')->teamRows)->not->toBeEmpty();

    expect(collect($component->viewData('rows'))->pluck('employee_id')->all())->toContain($supervisor->id, $operator->id);
});
