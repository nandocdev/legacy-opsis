<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Livewire\MyTeam;
use App\Modules\WfmModule\Models\AbsenceReasonCode;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeMyTeamFixtures(): array
{
    $wfmUser = User::factory()->create();
    $wfmUser->assignRole('wfm');

    $team = Team::create(['name' => 'Team Mi Equipo']);

    $manager = Employee::factory()->create(['user_id' => $wfmUser->id, 'team_id' => $team->id]);
    $agentUser = User::factory()->create();
    $agentUser->assignRole('operator');
    $agent = Employee::factory()->create(['user_id' => $agentUser->id, 'team_id' => $team->id, 'parent_id' => $manager->id]);

    return [$wfmUser, $team, $agent];
}

test('my team renders planilla semanal without colaboradores table', function () {
    [$wfmUser] = makeMyTeamFixtures();

    $this->actingAs($wfmUser);

    Livewire::test(MyTeam::class)
        ->assertSee('Planilla Semanal')
        ->assertSee('Total colaboradores')
        ->assertSee('Distribución por estado')
        ->assertDontSee('Buscar por nombre o identificador');
});

test('my team search filters the planilla semanal members', function () {
    [$wfmUser, , $agent] = makeMyTeamFixtures();

    $this->actingAs($wfmUser);

    Livewire::test(MyTeam::class)
        ->set('search', substr($agent->first_name, 0, 3))
        ->assertSee($agent->full_name)
        ->set('search', 'ZZZ-SIN-COINCIDENCIA')
        ->assertDontSee($agent->full_name);
});

test('supervisor can open the member detail without losing team context', function () {
    [$wfmUser, $team, $agent] = makeMyTeamFixtures();

    $weekStart = now()->startOfWeek();
    $week = WeeklySchedule::create([
        'week_start_date' => $weekStart->toDateString(),
        'week_end_date' => $weekStart->copy()->addDays(6)->toDateString(),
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

    AbsenceReasonCode::create([
        'name' => 'PRUEBA', 'short_code' => 'PRB',
        'requires_attachment' => false, 'is_excused' => true, 'color' => '#3b82f6',
    ]);

    $this->actingAs($wfmUser);

    Livewire::test(MyTeam::class)
        ->set('selectedTeam', $team->id)
        ->call('showMember', $agent->id)
        ->assertSet('detailMemberId', $agent->id)
        ->assertSet('selectedTeam', $team->id);
});
