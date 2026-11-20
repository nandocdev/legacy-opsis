<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Actions\ApproveShiftSwapAction;
use App\Modules\WfmModule\Actions\RevokeApprovedSwapAction;
use App\Modules\WfmModule\Livewire\WfmSwapApprovals;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Modules\WfmModule\Models\TemporalAssignment;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeRevocableSwap(string $startDate): array
{
    $directorate = Directorate::create(['name' => 'Dirección']);
    $department = Department::create(['name' => 'Depto', 'directorate_id' => $directorate->id]);
    $position = Position::create(['name' => 'Operador', 'department_id' => $department->id, 'position_code' => 'OP1']);

    $supervisorA = User::factory()->create();
    $supervisorB = User::factory()->create();
    $teamA = Team::factory()->create(['name' => 'Team A', 'supervisor_id' => $supervisorA->id]);
    $teamB = Team::factory()->create(['name' => 'Team B', 'supervisor_id' => $supervisorB->id]);

    $wfmUser = User::factory()->create();
    $wfmUser->assignRole('wfm');
    Employee::factory()->create(['user_id' => $wfmUser->id]);

    $requesterUser = User::factory()->create();
    $recipientUser = User::factory()->create();
    $requester = Employee::factory()->create(['team_id' => $teamA->id, 'position_id' => $position->id, 'user_id' => $requesterUser->id]);
    $recipient = Employee::factory()->create(['team_id' => $teamB->id, 'position_id' => $position->id, 'user_id' => $recipientUser->id]);

    $monday = Carbon::parse($startDate)->startOfWeek();
    $weeklySchedule = WeeklySchedule::create([
        'week_start_date' => $monday->toDateString(),
        'week_end_date' => $monday->copy()->addDays(6)->toDateString(),
        'status' => 'published',
    ]);

    $morning = Schedule::create(['name' => 'Mañana', 'start_time' => '08:00:00', 'end_time' => '16:00:00', 'total_minutes' => 480]);
    $afternoon = Schedule::create(['name' => 'Tarde', 'start_time' => '14:00:00', 'end_time' => '22:00:00', 'total_minutes' => 480]);

    $dayOfWeek = Carbon::parse($startDate)->dayOfWeekIso;

    $assignmentA = WeeklyScheduleAssignment::create([
        'weekly_schedule_id' => $weeklySchedule->id, 'employee_id' => $requester->id,
        'day_of_week' => $dayOfWeek, 'schedule_id' => $morning->id,
        'start_time' => '08:00:00', 'end_time' => '16:00:00',
    ]);
    $assignmentB = WeeklyScheduleAssignment::create([
        'weekly_schedule_id' => $weeklySchedule->id, 'employee_id' => $recipient->id,
        'day_of_week' => $dayOfWeek, 'schedule_id' => $afternoon->id,
        'start_time' => '14:00:00', 'end_time' => '22:00:00',
    ]);

    $swap = ShiftSwapRequest::create([
        'requester_id' => $requesterUser->id, 'recipient_id' => $recipientUser->id,
        'start_date' => $startDate, 'status' => 'accepted',
        'requester_assignment_snapshot' => $assignmentA->toArray(),
        'recipient_assignment_snapshot' => $assignmentB->toArray(),
    ]);

    return compact('wfmUser', 'requester', 'recipient', 'swap', 'assignmentA', 'assignmentB', 'weeklySchedule');
}

test('revoking an approved future swap restores original assignments', function () {
    ['wfmUser' => $wfmUser, 'requester' => $requester, 'recipient' => $recipient, 'swap' => $swap] =
        makeRevocableSwap(now()->addDays(5)->toDateString());

    app(ApproveShiftSwapAction::class)->execute($swap->id, $wfmUser->id);
    expect($swap->fresh()->status)->toBe('approved');
    expect(TemporalAssignment::where('source_type', 'shift_swap')->where('source_id', $swap->id)->count())->toBe(2);

    app(RevokeApprovedSwapAction::class)->execute($swap->id, $wfmUser->id, 'Se cancela la necesidad operativa');

    expect($swap->fresh()->status)->toBe('revoked');
    expect(TemporalAssignment::where('source_type', 'shift_swap')->where('source_id', $swap->id)->count())->toBe(0);

    $activeRequester = WeeklyScheduleAssignment::where('employee_id', $requester->id)->where('is_replaced', false)->first();
    $activeRecipient = WeeklyScheduleAssignment::where('employee_id', $recipient->id)->where('is_replaced', false)->first();
    expect($activeRequester->start_time->format('H:i'))->toBe('08:00');
    expect($activeRequester->swap_request_id)->toBeNull();
    expect($activeRecipient->start_time->format('H:i'))->toBe('14:00');
    expect($activeRecipient->swap_request_id)->toBeNull();

    $this->assertDatabaseHas('shift_swap_approvals', [
        'shift_swap_request_id' => $swap->id,
        'status' => 'revoked',
        'comment' => 'Se cancela la necesidad operativa',
    ]);
});

test('revoking a started or past swap is blocked', function () {
    ['wfmUser' => $wfmUser, 'swap' => $swap] = makeRevocableSwap(now()->subDay()->toDateString());

    app(ApproveShiftSwapAction::class)->execute($swap->id, $wfmUser->id);

    expect(fn () => app(RevokeApprovedSwapAction::class)->execute($swap->id, $wfmUser->id, 'Intento tardío'))
        ->toThrow(\RuntimeException::class, 'ya iniciado o ejecutado');

    expect($swap->fresh()->status)->toBe('approved');
});

test('revoking after manual edits is blocked without side effects', function () {
    ['wfmUser' => $wfmUser, 'requester' => $requester, 'swap' => $swap] = makeRevocableSwap(now()->addDays(5)->toDateString());

    app(ApproveShiftSwapAction::class)->execute($swap->id, $wfmUser->id);

    $otherSchedule = Schedule::create(['name' => 'Noche', 'start_time' => '22:00:00', 'end_time' => '06:00:00', 'total_minutes' => 480]);

    WeeklyScheduleAssignment::where('employee_id', $requester->id)
        ->where('is_replaced', false)
        ->update(['schedule_id' => $otherSchedule->id]);

    expect(fn () => app(RevokeApprovedSwapAction::class)->execute($swap->id, $wfmUser->id, 'Intento con deriva'))
        ->toThrow(\RuntimeException::class, 'posible edición manual');

    expect($swap->fresh()->status)->toBe('approved');
});

test('revoking twice is blocked', function () {
    ['wfmUser' => $wfmUser, 'swap' => $swap] = makeRevocableSwap(now()->addDays(5)->toDateString());

    app(ApproveShiftSwapAction::class)->execute($swap->id, $wfmUser->id);
    app(RevokeApprovedSwapAction::class)->execute($swap->id, $wfmUser->id, 'Primera revocación');

    expect(fn () => app(RevokeApprovedSwapAction::class)->execute($swap->id, $wfmUser->id, 'Segunda revocación'))
        ->toThrow(\RuntimeException::class, 'en estado aprobado');
});

test('wfm approvals ui requires a reason to revoke', function () {
    ['wfmUser' => $wfmUser, 'swap' => $swap] = makeRevocableSwap(now()->addDays(5)->toDateString());

    app(ApproveShiftSwapAction::class)->execute($swap->id, $wfmUser->id);

    $this->actingAs($wfmUser);

    Livewire::test(WfmSwapApprovals::class)
        ->call('openDecision', $swap->id, 'revoke')
        ->assertSet('decisionKind', 'revoke')
        ->call('confirmDecision')
        ->assertHasErrors(['decisionComment']);

    expect($swap->fresh()->status)->toBe('approved');

    Livewire::test(WfmSwapApprovals::class)
        ->call('openDecision', $swap->id, 'revoke')
        ->set('decisionComment', 'Se cancela la necesidad operativa')
        ->call('confirmDecision')
        ->assertHasNoErrors();

    expect($swap->fresh()->status)->toBe('revoked');
});
