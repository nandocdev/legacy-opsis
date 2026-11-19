<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Livewire\PlanningWorkspace;
use App\Modules\WfmModule\Models\AbsenceReasonCode;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makePlanningWorkspaceFixtures(): array
{
    $wfmUser = User::factory()->create();
    $wfmUser->assignRole('wfm');

    $team = Team::create(['name' => 'Team Planning']);

    $monday = now()->startOfWeek();
    $week = WeeklySchedule::create([
        'week_start_date' => $monday->toDateString(),
        'week_end_date' => $monday->copy()->addDays(6)->toDateString(),
        'status' => 'draft',
    ]);

    $agentUser = User::factory()->create();
    $agentUser->assignRole('operator');
    $agent = Employee::factory()->create(['user_id' => $agentUser->id, 'team_id' => $team->id]);

    $schedule = Schedule::create([
        'name' => 'Mañana', 'start_time' => '08:00:00', 'end_time' => '16:00:00', 'total_minutes' => 480,
    ]);

    $reason = AbsenceReasonCode::create([
        'name' => 'PRUEBA', 'short_code' => 'PRB',
        'requires_attachment' => false, 'is_excused' => true, 'color' => '#3b82f6',
    ]);

    return [$wfmUser, $team, $week, $agent, $schedule, $reason];
}

test('planning workspace renders week context kpis and tabs', function () {
    [$wfmUser, $team, $week] = makePlanningWorkspaceFixtures();

    $this->actingAs($wfmUser);

    Livewire::test(PlanningWorkspace::class, ['week' => $week->id])
        ->assertSet('weekId', $week->id)
        ->assertSee('Planificación semanal')
        ->assertSee('Resumen')
        ->assertSee('Equipos')
        ->assertSee('Importar');
});

test('validation detects shift exception collisions', function () {
    [$wfmUser, $team, $week, $agent, $schedule, $reason] = makePlanningWorkspaceFixtures();

    WeeklyScheduleAssignment::create([
        'weekly_schedule_id' => $week->id,
        'employee_id' => $agent->id,
        'day_of_week' => 1,
        'schedule_id' => $schedule->id,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
    ]);

    ScheduleException::create([
        'employee_id' => $agent->id,
        'absence_reason_code_id' => $reason->id,
        'start_at' => $week->week_start_date->copy()->setTime(10, 0),
        'end_at' => $week->week_start_date->copy()->setTime(12, 0),
        'is_full_day' => false,
    ]);

    $this->actingAs($wfmUser);

    Livewire::test(PlanningWorkspace::class, ['week' => $week->id])
        ->call('runValidation')
        ->assertSee('Errores que impiden publicar');
});

test('publish is blocked while blocking errors exist', function () {
    [$wfmUser, $team, $week, $agent, $schedule, $reason] = makePlanningWorkspaceFixtures();

    WeeklyScheduleAssignment::create([
        'weekly_schedule_id' => $week->id,
        'employee_id' => $agent->id,
        'day_of_week' => 1,
        'schedule_id' => $schedule->id,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
    ]);

    ScheduleException::create([
        'employee_id' => $agent->id,
        'absence_reason_code_id' => $reason->id,
        'start_at' => $week->week_start_date->copy()->setTime(10, 0),
        'end_at' => $week->week_start_date->copy()->setTime(12, 0),
        'is_full_day' => false,
    ]);

    $this->actingAs($wfmUser);

    Livewire::test(PlanningWorkspace::class, ['week' => $week->id])
        ->call('runValidation')
        ->call('publishWeek');

    expect($week->fresh()->status)->toBe('draft');
});

test('validation warns about employees without assignments', function () {
    [$wfmUser, $team, $week] = makePlanningWorkspaceFixtures();

    $this->actingAs($wfmUser);

    Livewire::test(PlanningWorkspace::class, ['week' => $week->id])
        ->call('runValidation')
        ->assertSee('Sin asignación');
});
