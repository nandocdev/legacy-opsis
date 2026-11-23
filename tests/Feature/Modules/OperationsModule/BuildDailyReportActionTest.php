<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\AgentRealtimeState;
use App\Modules\ConnectModule\Models\AgentStateTransition;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\OperationsModule\Actions\BuildDailyReportAction;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Modules\WfmModule\Models\DailyOperatorReport;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Carbon\Carbon;

function createDailyReportTransition(Employee $employee, string $state, string $time, int $seconds, ?string $reason = null): AgentStateTransition
{
    return AgentStateTransition::create([
        'agent_login_id' => $employee->username,
        'employee_id' => $employee->id,
        'transition_time' => Carbon::parse($time),
        'agent_state' => $state,
        'reason_code' => $reason,
        'duration' => $seconds,
    ]);
}

function createDailyReportCall(Employee $employee, CallQueue $queue, string $time, int $disposition, int $talk = 0, int $hold = 0, int $work = 0): CallRecord
{
    static $sequence = 0;
    $sequence++;

    return CallRecord::create([
        'cisco_call_id' => 'call-'.$employee->id.'-'.$sequence,
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '6000-'.$sequence,
        'ivr_started_at' => Carbon::parse($time),
        'talk_time' => $talk,
        'hold_time' => $hold,
        'work_time' => $work,
        'queue_time' => 15,
        'contact_disposition' => $disposition,
        'employee_id' => $employee->id,
    ]);
}

beforeEach(function () {
    $this->date = Carbon::parse('2026-10-05');

    $week = WeeklySchedule::factory()->create([
        'week_start_date' => '2026-10-05',
        'week_end_date' => '2026-10-11',
        'status' => 'published',
    ]);

    $schedule = Schedule::factory()->create([
        'lunch_minutes' => 60,
        'break_minutes' => 15,
    ]);

    $this->employeeWithData = Employee::factory()->create([
        'first_name' => 'Ana',
        'last_name' => 'ConDatos',
        'is_active' => true,
    ]);

    $this->employeeWithoutData = Employee::factory()->create([
        'first_name' => 'Beto',
        'last_name' => 'SinDatos',
        'is_active' => true,
    ]);

    WeeklyScheduleAssignment::factory()->create([
        'weekly_schedule_id' => $week->id,
        'employee_id' => $this->employeeWithData->id,
        'schedule_id' => $schedule->id,
        'day_of_week' => 1,
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
        'lunch_start_time' => '12:00:00',
        'lunch_end_time' => '13:00:00',
        'break_start_time' => '10:00:00',
        'break_end_time' => '10:15:00',
    ]);

    WeeklyScheduleAssignment::factory()->create([
        'weekly_schedule_id' => $week->id,
        'employee_id' => $this->employeeWithoutData->id,
        'schedule_id' => $schedule->id,
        'day_of_week' => 1,
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
    ]);

    AgentRealtimeState::create([
        'employee_id' => $this->employeeWithData->id,
        'external_id' => $this->employeeWithData->username,
        'current_state' => 'READY',
        'last_changed_at' => Carbon::parse('2026-10-05 10:30:00'),
    ]);

    createDailyReportTransition($this->employeeWithData, 'READY', '2026-10-05 08:00:00', 3600);
    createDailyReportTransition($this->employeeWithData, 'TALKING', '2026-10-05 09:00:00', 1800);
    createDailyReportTransition($this->employeeWithData, 'WORK', '2026-10-05 09:30:00', 600);
    createDailyReportTransition($this->employeeWithData, 'NOT_READY', '2026-10-05 09:40:00', 1800, 'LUNCH');
    createDailyReportTransition($this->employeeWithData, 'NOT_READY', '2026-10-05 10:10:00', 600, 'BREAK');
    createDailyReportTransition($this->employeeWithData, 'NOT_READY', '2026-10-05 10:20:00', 900, 'ASIGNACION');
    createDailyReportTransition($this->employeeWithData, 'LOGOUT', '2026-10-05 10:35:00', 5100);

    $this->queueA = CallQueue::create(['name' => 'CSQ_TEST_ANA', 'is_active' => true]);
    $this->queueB = CallQueue::create(['name' => 'CSQ_TEST_BETO', 'is_active' => true]);

    createDailyReportCall($this->employeeWithData, $this->queueA, '2026-10-05 09:05:00', 2, 120, 10, 30);
    createDailyReportCall($this->employeeWithData, $this->queueA, '2026-10-05 09:20:00', 2, 180, 20, 60);
    createDailyReportCall($this->employeeWithData, $this->queueA, '2026-10-05 09:35:00', 1);

    createDailyReportCall($this->employeeWithoutData, $this->queueB, '2026-10-05 09:10:00', 2, 90, 0, 30);
});

test('builds per-operator data without leaking calls between employees', function () {
    $employees = Employee::with('team', 'position')
        ->whereIn('id', [$this->employeeWithData->id, $this->employeeWithoutData->id])
        ->orderBy('id')
        ->get();

    $snapshots = app(BuildDailyReportAction::class)->execute($employees, $this->date);

    $withData = $snapshots[$this->employeeWithData->id];
    $withoutData = $snapshots[$this->employeeWithoutData->id];

    expect($withData->callsOffered)->toBe(3)
        ->and($withData->callsHandled)->toBe(2)
        ->and($withData->queuePerformance)->toHaveCount(1)
        ->and($withData->queuePerformance[0]['queue_name'])->toBe('CSQ_TEST_ANA')
        ->and($withData->queuePerformance[0]['handled'])->toBe(2)
        ->and($withoutData->callsOffered)->toBe(1)
        ->and($withoutData->callsHandled)->toBe(1)
        ->and($withoutData->queuePerformance[0]['queue_name'])->toBe('CSQ_TEST_BETO');
});

test('splits state durations into unique buckets and resolves the real entry from transitions', function () {
    $employees = Employee::with('team', 'position')
        ->whereIn('id', [$this->employeeWithData->id])
        ->get();

    $snapshot = app(BuildDailyReportAction::class)->execute($employees, $this->date)[$this->employeeWithData->id];

    expect($snapshot->loggedInSeconds)->toBe(9300)
        ->and($snapshot->talkSeconds)->toBe(1800)
        ->and($snapshot->readySeconds)->toBe(3600)
        ->and($snapshot->workSeconds)->toBe(600)
        ->and($snapshot->notReadySeconds)->toBe(900)
        ->and($snapshot->realtimeLunchSeconds)->toBe(1800)
        ->and($snapshot->realtimeBreakSeconds)->toBe(600)
        ->and($snapshot->realtimeEntry)->toBe('08:00')
        ->and($snapshot->isConnected)->toBeTrue()
        ->and($snapshot->stateBreakdown->totalSeconds())->toBe(14400);
});

test('operator without transitions reports absence instead of fake zeros for entry', function () {
    $employees = Employee::with('team', 'position')
        ->whereIn('id', [$this->employeeWithoutData->id])
        ->get();

    $snapshot = app(BuildDailyReportAction::class)->execute($employees, $this->date)[$this->employeeWithoutData->id];

    expect($snapshot->realtimeEntry)->toBeNull()
        ->and($snapshot->loggedInSeconds)->toBe(0)
        ->and($snapshot->realtimeLunchSeconds)->toBe(0)
        ->and($snapshot->isConnected)->toBeFalse()
        ->and($snapshot->scheduledEntry)->toBe('08:00')
        ->and($snapshot->callsHandled)->toBe(1);
});

test('uses the team membership valid on the report date instead of the current team', function () {
    $currentTeam = Team::factory()->create(['name' => 'Equipo Actual']);
    $historicalTeam = Team::factory()->create(['name' => 'Equipo Histórico']);

    $employee = Employee::factory()->create([
        'team_id' => $currentTeam->id,
        'is_active' => true,
    ]);

    TeamMember::create([
        'team_id' => $historicalTeam->id,
        'employee_id' => $employee->id,
        'joined_at' => '2026-01-01',
        'left_at' => '2026-10-31',
        'is_active' => false,
    ]);

    TeamMember::create([
        'team_id' => $currentTeam->id,
        'employee_id' => $employee->id,
        'joined_at' => '2026-11-01',
        'left_at' => null,
        'is_active' => true,
    ]);

    $snapshot = app(BuildDailyReportAction::class)
        ->execute(Employee::with('team', 'position')->whereKey($employee->id)->get(), $this->date)[$employee->id];

    expect($snapshot->teamName)->toBe('Equipo Histórico');
});

test('summarizes the visible scope with hourly volume, queues and incidents', function () {
    $employees = Employee::with('team', 'position')
        ->whereIn('id', [$this->employeeWithData->id, $this->employeeWithoutData->id])
        ->orderBy('id')
        ->get();

    $action = app(BuildDailyReportAction::class);
    $snapshots = $action->execute($employees, $this->date);
    $summary = $action->summarize($snapshots, $this->date);

    expect($summary->operatorsTotal)->toBe(2)
        ->and($summary->operatorsScheduled)->toBe(2)
        ->and($summary->operatorsConnected)->toBe(1)
        ->and($summary->callsOffered)->toBe(4)
        ->and($summary->callsHandled)->toBe(3)
        ->and($summary->callsAbandoned)->toBe(1)
        ->and($summary->ahtSeconds)->toEqualWithDelta(180.0, 0.1)
        ->and($summary->occupancyPct)->toEqualWithDelta(40.0, 0.01)
        ->and($summary->productivityPct)->toEqualWithDelta(25.81, 0.01)
        ->and($summary->incidentsCount)->toBe(1)
        ->and($summary->incompleteCount)->toBe(1);

    expect($summary->hourlyCalls['has_data'])->toBeTrue()
        ->and($summary->hourlyCalls['peak_label'])->toBe('09:00')
        ->and($summary->hourlyCalls['peak_value'])->toBe(4)
        ->and(array_sum($summary->hourlyCalls['offered']))->toBe(4)
        ->and(array_sum($summary->hourlyCalls['handled']))->toBe(3);

    $distribution = collect($summary->stateDistribution)->pluck('minutes', 'label');
    expect($distribution->get('Productivo'))->toBe(40)
        ->and($distribution->get('Disponible'))->toBe(60)
        ->and($distribution->get('Auxiliar'))->toBe(55)
        ->and($distribution->get('Desconectado'))->toBe(85);

    expect($summary->queueRows)->toHaveCount(2)
        ->and($summary->queueRows[0]['queue_name'])->toBe('CSQ_TEST_ANA')
        ->and($summary->queueRows[0]['handled'])->toBe(2)
        ->and($summary->teamRows)->toHaveCount(1)
        ->and($summary->teamRows[0]['operators'])->toBe(2)
        ->and($summary->teamRows[0]['calls_handled'])->toBe(3);
});

test('flags a late operator in the incident groups', function () {
    $lateEmployee = Employee::factory()->create(['is_active' => true]);

    $week = WeeklySchedule::where('week_start_date', '2026-10-05')->firstOrFail();

    WeeklyScheduleAssignment::factory()->create([
        'weekly_schedule_id' => $week->id,
        'employee_id' => $lateEmployee->id,
        'day_of_week' => 1,
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
    ]);

    createDailyReportTransition($lateEmployee, 'READY', '2026-10-05 08:07:00', 600);

    $action = app(BuildDailyReportAction::class);
    $snapshots = $action->execute(
        Employee::with('team', 'position')->whereKey($lateEmployee->id)->get(),
        $this->date
    );
    $summary = $action->summarize($snapshots, $this->date);

    $snapshot = $snapshots[$lateEmployee->id];

    expect($snapshot->isLate)->toBeTrue()
        ->and($snapshot->entryDiffMinutes)->toBe(7)
        ->and($summary->lateCount)->toBe(1)
        ->and($summary->incidentsCount)->toBe(1)
        ->and($summary->lateRows[0]['employee_id'])->toBe($lateEmployee->id);
});

test('reads adherence only from the consolidated daily report', function () {
    DailyOperatorReport::create([
        'employee_id' => $this->employeeWithData->id,
        'report_date' => '2026-10-05',
        'adherence_pct' => 92.5,
        'is_complete' => true,
    ]);

    $action = app(BuildDailyReportAction::class);
    $snapshots = $action->execute(
        Employee::with('team', 'position')->whereKey($this->employeeWithData->id)->get(),
        $this->date
    );

    expect($snapshots[$this->employeeWithData->id]->adherencePct)->toEqualWithDelta(92.5, 0.01);
});
