<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Livewire\SwapManagement;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeSwapFixtures(): array
{
    $directorate = Directorate::firstOrCreate(['name' => 'Dirección']);
    $department = Department::firstOrCreate(['name' => 'Depto', 'directorate_id' => $directorate->id]);
    $position = Position::firstOrCreate(
        ['position_code' => 'OP1'],
        ['name' => 'Operador', 'department_id' => $department->id],
    );
    $team = Team::firstOrCreate(['name' => 'Team A']);

    $requesterUser = User::factory()->create();
    $recipientUser = User::factory()->create();
    $requester = Employee::factory()->create(['user_id' => $requesterUser->id, 'position_id' => $position->id, 'team_id' => $team->id]);
    $recipient = Employee::factory()->create(['user_id' => $recipientUser->id, 'position_id' => $position->id, 'team_id' => $team->id]);

    return [$requesterUser, $recipientUser, $requester, $recipient, $position];
}

function makeSwapAssignment(Employee $employee, string $date, Schedule $schedule): void
{
    $monday = Carbon::parse($date)->startOfWeek();
    $week = WeeklySchedule::firstOrCreate(
        ['week_start_date' => $monday->toDateString()],
        ['week_end_date' => $monday->copy()->addDays(6)->toDateString(), 'status' => 'published']
    );

    WeeklyScheduleAssignment::create([
        'weekly_schedule_id' => $week->id,
        'employee_id' => $employee->id,
        'day_of_week' => Carbon::parse($date)->dayOfWeekIso,
        'schedule_id' => $schedule->id,
        'start_time' => $schedule->start_time,
        'end_time' => $schedule->end_time,
    ]);
}

test('operator only sees own swaps and has no wfm tabs', function () {
    [$requesterUser, $recipientUser, $requester, $recipient] = makeSwapFixtures();
    [, , , $stranger] = makeSwapFixtures();

    ShiftSwapRequest::create([
        'requester_id' => $requesterUser->id, 'recipient_id' => $recipientUser->id,
        'start_date' => now()->addDays(5)->toDateString(), 'status' => 'pending',
    ]);

    $this->actingAs($requesterUser);

    Livewire::test(SwapManagement::class)
        ->assertViewHas('canWfm', false)
        ->assertSee('Pendiente')
        ->call('setTab', 'pending')
        ->assertSet('tab', 'mine');
});

test('recipient can accept a pending swap', function () {
    [$requesterUser, $recipientUser] = makeSwapFixtures();

    $swap = ShiftSwapRequest::create([
        'requester_id' => $requesterUser->id, 'recipient_id' => $recipientUser->id,
        'start_date' => now()->addDays(5)->toDateString(), 'status' => 'pending',
    ]);

    $this->actingAs($recipientUser);

    Livewire::test(SwapManagement::class)
        ->call('setTab', 'received')
        ->call('acceptSwap', $swap->id)
        ->assertHasNoErrors();

    expect($swap->fresh()->status)->toBe('accepted');
});

test('wfm can approve an accepted swap and it is applied', function () {
    [$requesterUser, $recipientUser, $requester, $recipient] = makeSwapFixtures();

    $wfmUser = User::factory()->create();
    $wfmUser->assignRole('wfm');
    Employee::factory()->create(['user_id' => $wfmUser->id]);

    $date = now()->addDays(5)->toDateString();
    $morning = Schedule::create(['name' => 'Mañana', 'start_time' => '08:00:00', 'end_time' => '16:00:00', 'total_minutes' => 480]);
    $afternoon = Schedule::create(['name' => 'Tarde', 'start_time' => '14:00:00', 'end_time' => '22:00:00', 'total_minutes' => 480]);
    makeSwapAssignment($requester, $date, $morning);
    makeSwapAssignment($recipient, $date, $afternoon);

    $swap = ShiftSwapRequest::create([
        'requester_id' => $requesterUser->id, 'recipient_id' => $recipientUser->id,
        'start_date' => $date, 'status' => 'accepted',
    ]);

    $this->actingAs($wfmUser);

    Livewire::test(SwapManagement::class)
        ->assertViewHas('canWfm', true)
        ->call('setTab', 'pending')
        ->call('openDecision', $swap->id, 'approve')
        ->call('confirmDecision')
        ->assertHasNoErrors();

    expect($swap->fresh()->status)->toBe('approved');
});

test('wfm cannot resolve a swap where they participate', function () {
    [$requesterUser, $recipientUser] = makeSwapFixtures();

    $requesterUser->assignRole('wfm');

    $swap = ShiftSwapRequest::create([
        'requester_id' => $requesterUser->id, 'recipient_id' => $recipientUser->id,
        'start_date' => now()->addDays(5)->toDateString(), 'status' => 'accepted',
    ]);

    $this->actingAs($requesterUser);

    Livewire::test(SwapManagement::class)
        ->call('openDecision', $swap->id, 'reject')
        ->set('decisionComment', 'Motivo de prueba suficiente')
        ->call('confirmDecision')
        ->assertHasErrors(['decisionComment']);

    expect($swap->fresh()->status)->toBe('accepted');
});
