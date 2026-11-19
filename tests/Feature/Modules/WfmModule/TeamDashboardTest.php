<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Livewire\TeamDashboard;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeDashboardTeam(): array
{
    $wfmUser = User::factory()->create();
    $wfmUser->assignRole('wfm');

    $team = Team::create(['name' => 'Team Dashboard']);

    $manager = Employee::factory()->create(['user_id' => $wfmUser->id, 'team_id' => $team->id]);
    $agentUser = User::factory()->create();
    $agentUser->assignRole('operator');
    $agent = Employee::factory()->create(['user_id' => $agentUser->id, 'team_id' => $team->id]);

    return [$wfmUser, $team, $agent];
}

test('team dashboard renders with team context and empty states', function () {
    [$wfmUser, $team] = makeDashboardTeam();

    $this->actingAs($wfmUser);

    Livewire::test(TeamDashboard::class)
        ->assertSet('teamId', $team->id)
        ->assertSee('Disponibilidad del equipo')
        ->assertSee('Sin solicitudes pendientes del equipo.')
        ->assertSee('Sin excepciones registradas hoy.');
});

test('team dashboard lists team pending leave requests', function () {
    [$wfmUser, $team, $agent] = makeDashboardTeam();

    LeaveRequest::create([
        'employee_id' => $agent->id,
        'type' => 'cuatrimestral',
        'start_time' => now()->addDays(2)->setTime(8, 0),
        'end_time' => now()->addDays(2)->setTime(12, 0),
        'minutes' => 240,
        'status' => 'pending',
        'reason' => 'Motivo de prueba para dashboard',
    ]);

    $this->actingAs($wfmUser);

    Livewire::test(TeamDashboard::class)
        ->assertSee('Solicitudes pendientes')
        ->assertSee($agent->full_name);
});

test('team dashboard coverage counts scheduled assignments', function () {
    [$wfmUser, $team, $agent] = makeDashboardTeam();

    $today = now()->toDateString();
    $monday = now()->startOfWeek();

    $week = WeeklySchedule::create([
        'week_start_date' => $monday->toDateString(),
        'week_end_date' => $monday->copy()->addDays(6)->toDateString(),
        'status' => 'published',
    ]);

    $schedule = Schedule::create([
        'name' => 'Mañana', 'start_time' => '08:00:00', 'end_time' => '16:00:00', 'total_minutes' => 480,
    ]);

    WeeklyScheduleAssignment::create([
        'weekly_schedule_id' => $week->id,
        'employee_id' => $agent->id,
        'day_of_week' => now()->dayOfWeekIso,
        'schedule_id' => $schedule->id,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
    ]);

    $this->actingAs($wfmUser);

    Livewire::test(TeamDashboard::class)
        ->assertSee('Cobertura por franja')
        ->assertSee('Programados hoy');
});
