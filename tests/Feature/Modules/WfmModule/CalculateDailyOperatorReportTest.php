<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\AgentStateTransition;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Actions\CalculateDailyOperatorReportAction;
use App\Modules\WfmModule\Models\DailyOperatorReport;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Carbon\Carbon;

function createOperatorReportTransition(Employee $employee, string $state, string $time, int $seconds, ?string $reason = null): AgentStateTransition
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

function createOperatorReportCall(Employee $employee, CallQueue $queue, string $time, int $disposition, int $talk = 0, int $hold = 0, int $work = 0): CallRecord
{
    static $sequence = 0;
    $sequence++;

    return CallRecord::create([
        'cisco_call_id' => 'operator-call-'.$employee->id.'-'.$sequence,
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '7000-'.$sequence,
        'ivr_started_at' => Carbon::parse($time),
        'talk_time' => $talk,
        'hold_time' => $hold,
        'work_time' => $work,
        'queue_time' => 10,
        'contact_disposition' => $disposition,
        'employee_id' => $employee->id,
    ]);
}

beforeEach(function () {
    $this->date = '2026-10-05';

    $week = WeeklySchedule::factory()->create([
        'week_start_date' => '2026-10-05',
        'week_end_date' => '2026-10-11',
        'status' => 'published',
    ]);

    $schedule = Schedule::factory()->create([
        'lunch_minutes' => 60,
        'break_minutes' => 15,
    ]);

    $this->employee = Employee::factory()->create([
        'first_name' => 'Carlos',
        'last_name' => 'Operador',
        'is_active' => true,
    ]);

    WeeklyScheduleAssignment::factory()->create([
        'weekly_schedule_id' => $week->id,
        'employee_id' => $this->employee->id,
        'schedule_id' => $schedule->id,
        'day_of_week' => 1,
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
        'lunch_start_time' => '12:00:00',
        'lunch_end_time' => '13:00:00',
        'break_start_time' => '10:00:00',
        'break_end_time' => '10:15:00',
    ]);
});

test('persists every state, call and KPI without placeholder values', function () {
    createOperatorReportTransition($this->employee, 'READY', '2026-10-05 08:00:00', 3600);
    createOperatorReportTransition($this->employee, 'TALKING', '2026-10-05 09:00:00', 1800);
    createOperatorReportTransition($this->employee, 'WORK', '2026-10-05 09:30:00', 600);
    createOperatorReportTransition($this->employee, 'NOT_READY', '2026-10-05 09:40:00', 1800, 'LUNCH');
    createOperatorReportTransition($this->employee, 'NOT_READY', '2026-10-05 10:10:00', 600, 'BREAK');
    createOperatorReportTransition($this->employee, 'NOT_READY', '2026-10-05 10:20:00', 900, 'ASIGNACION');
    createOperatorReportTransition($this->employee, 'LOGOUT', '2026-10-05 10:35:00', 5100);

    $queue = CallQueue::create(['name' => 'CSQ_TEST_REPORT', 'is_active' => true]);

    createOperatorReportCall($this->employee, $queue, '2026-10-05 09:05:00', 2, 120, 10, 30);
    createOperatorReportCall($this->employee, $queue, '2026-10-05 09:20:00', 2, 180, 20, 60);
    createOperatorReportCall($this->employee, $queue, '2026-10-05 09:35:00', 1);

    $report = app(CalculateDailyOperatorReportAction::class)->execute($this->employee->id, $this->date);

    expect($report->talk_seconds)->toBe(1800)
        ->and($report->ready_seconds)->toBe(3600)
        ->and($report->acw_seconds)->toBe(600)
        ->and($report->not_ready_seconds)->toBe(900)
        ->and($report->lunch_seconds)->toBe(1800)
        ->and($report->break_seconds)->toBe(600)
        ->and($report->offline_seconds)->toBe(5100)
        ->and($report->total_calls)->toBe(3)
        ->and($report->handled_calls)->toBe(2)
        ->and($report->abandoned_calls)->toBe(1)
        ->and($report->total_talk_seconds)->toBe(300)
        ->and($report->total_hold_seconds)->toBe(30)
        ->and($report->total_work_seconds)->toBe(90)
        ->and($report->avg_handle_time)->toEqualWithDelta(210.0, 0.01)
        ->and($report->occupancy_pct)->toEqualWithDelta(40.0, 0.01)
        ->and($report->productivity_pct)->toEqualWithDelta(25.81, 0.01)
        ->and($report->adherence_pct)->toEqualWithDelta(18.5, 0.1)
        ->and($report->entry_diff_minutes)->toBe(0)
        ->and($report->is_complete)->toBeTrue()
        ->and($report->real_entry?->format('H:i'))->toBe('08:00');
});

test('keeps KPIs null or zero when there is no data instead of inventing values', function () {
    $employee = Employee::factory()->create(['is_active' => true]);

    $report = app(CalculateDailyOperatorReportAction::class)->execute($employee->id, $this->date);

    expect($report->adherence_pct)->toBeNull()
        ->and($report->avg_handle_time)->toBeNull()
        ->and($report->real_entry)->toBeNull()
        ->and($report->entry_diff_minutes)->toBeNull()
        ->and($report->occupancy_pct)->toBe(0.0)
        ->and($report->productivity_pct)->toBe(0.0)
        ->and($report->total_calls)->toBe(0)
        ->and($report->handled_calls)->toBe(0)
        ->and($report->abandoned_calls)->toBe(0);
});

test('records tardiness in minutes against the scheduled start', function () {
    createOperatorReportTransition($this->employee, 'READY', '2026-10-05 08:07:00', 600);

    $report = app(CalculateDailyOperatorReportAction::class)->execute($this->employee->id, $this->date);

    expect($report->real_entry?->format('H:i'))->toBe('08:07')
        ->and($report->entry_diff_minutes)->toBe(7);
});

test('is idempotent for the same employee and date', function () {
    createOperatorReportTransition($this->employee, 'READY', '2026-10-05 08:00:00', 3600);

    $action = app(CalculateDailyOperatorReportAction::class);
    $first = $action->execute($this->employee->id, $this->date);
    $second = $action->execute($this->employee->id, $this->date);

    expect(DailyOperatorReport::where('employee_id', $this->employee->id)->count())->toBe(1)
        ->and($second->id)->toBe($first->id)
        ->and($second->ready_seconds)->toBe(3600);
});

test('command validates the date and reports a failure code when nothing can be processed', function () {
    $this->artisan('wfm:calculate-daily-reports', ['--date' => '2026-13-01'])
        ->assertExitCode(1);

    $this->artisan('wfm:calculate-daily-reports', ['--date' => $this->date])
        ->assertExitCode(0);

    expect(DailyOperatorReport::where('employee_id', $this->employee->id)
        ->whereDate('report_date', $this->date)
        ->exists())->toBeTrue();
});
