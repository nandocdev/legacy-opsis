<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\OperationsModule\Actions\CalculateDailyMetricsAction;
use App\Modules\OperationsModule\Models\AttendanceIncident;
use App\Modules\OperationsModule\Models\IncidentType;
use App\Modules\OperationsModule\Models\QueueDailyMetric;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\ReportingModule\Actions\FetchReportDataAction;
use App\Modules\ReportingModule\DTOs\ReportFilterDTO;
use App\Modules\ReportingModule\Enums\ReportFormatEnum;
use App\Modules\ReportingModule\Repositories\EloquentReportDataRepository;
use App\Modules\WfmModule\Models\AbsenceReasonCode;
use App\Modules\WfmModule\Models\ActivityType;
use App\Modules\WfmModule\Models\DailyOperatorReport;
use App\Modules\WfmModule\Models\IntradayActivity;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Carbon\Carbon;

beforeEach(function () {
    $this->repository = app(EloquentReportDataRepository::class);

    $this->team = Team::factory()->create(['name' => 'Soporte']);
    $this->employee = Employee::factory()->create([
        'team_id' => $this->team->id,
        'first_name' => 'Juan',
        'last_name' => 'Perez',
    ]);

    $this->filters = new ReportFilterDTO(
        dateFrom: '2026-07-01',
        dateTo: '2026-07-31',
        format: ReportFormatEnum::Pdf,
    );
});

it('getTardinessData returns tardiness from schedule exceptions', function () {
    AbsenceReasonCode::create(['name' => 'Tardanza Justificada', 'short_code' => 'T.J.', 'is_excused' => true]);

    ScheduleException::create([
        'employee_id' => $this->employee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-15 08:15:00'),
        'end_at' => Carbon::parse('2026-07-15 08:45:00'),
        'is_full_day' => false,
    ]);

    $rows = $this->repository->getTardinessData($this->filters);

    expect($rows)->toHaveCount(1);
    expect($rows->first()->employeeName)->toBe('Juan Perez');
    expect($rows->first()->minutesLate)->toBe(30);
});

it('getLeavesData returns leave requests', function () {
    AbsenceReasonCode::create(['name' => 'Permiso Médico', 'short_code' => 'P', 'is_excused' => true]);

    ScheduleException::create([
        'employee_id' => $this->employee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-20 09:00:00'),
        'end_at' => Carbon::parse('2026-07-20 17:00:00'),
        'is_full_day' => false,
    ]);

    $rows = $this->repository->getLeavesData($this->filters);

    expect($rows)->toHaveCount(1);
    expect($rows->first()->leaveType)->toBe('Permiso Médico');
});

it('getVacationsData returns vacation records', function () {
    AbsenceReasonCode::create(['name' => 'Vacaciones', 'short_code' => 'V.', 'is_excused' => true]);

    ScheduleException::create([
        'employee_id' => $this->employee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-10 00:00:00'),
        'end_at' => Carbon::parse('2026-07-14 23:59:59'),
        'is_full_day' => true,
    ]);

    $rows = $this->repository->getVacationsData($this->filters);

    expect($rows)->toHaveCount(1);
    expect($rows->first()->daysTaken)->toBeGreaterThanOrEqual(5);
});

it('getVolumeDetailData returns call volume per queue', function () {
    $queue = CallQueue::create(['name' => 'Soporte', 'is_active' => true]);

    // El repositorio de volumen ahora consume queue_daily_metrics (DW).
    QueueDailyMetric::create([
        'queue_id' => $queue->id,
        'metric_date' => '2026-07-15',
        'offered_calls' => 1,
        'handled_calls' => 1,
        'abandoned_calls' => 0,
        'sl_calls' => 1,
        'total_talk_seconds' => 120,
        'total_work_seconds' => 30,
        'total_hold_seconds' => 0,
        'total_wait_seconds' => 10,
        'max_wait_seconds' => 10,
        'min_wait_seconds' => 10,
        'total_abandon_seconds' => 0,
    ]);

    $rows = $this->repository->getVolumeDetailData($this->filters);

    expect($rows)->toHaveCount(1);
    expect($rows->first()->queueName)->toBe('Soporte');
    expect($rows->first()->handled)->toBe(1);
});

it('getRawAbsenteeismData returns scheduled employees without login', function () {
    $schedule = Schedule::factory()->create();
    $weeklySchedule = WeeklySchedule::factory()->create([
        'week_start_date' => '2026-06-29',
        'week_end_date' => '2026-07-05',
        'status' => 'published',
    ]);
    WeeklyScheduleAssignment::factory()->create([
        'weekly_schedule_id' => $weeklySchedule->id,
        'employee_id' => $this->employee->id,
        'schedule_id' => $schedule->id,
        'day_of_week' => 3, // Wednesday = 2026-07-01
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
    ]);

    $rows = $this->repository->getRawAbsenteeismData($this->filters);

    expect($rows)->toHaveCount(1);
    expect($rows->first()->employeeName)->toBe('Juan Perez');
    expect($rows->first()->causeName)->toBe('Sin inicio de sesión');
    expect($rows->first()->isJustified)->toBeFalse();
});

it('getRawAbsenteeismData excludes employees who logged in', function () {
    $schedule = Schedule::factory()->create();
    $weeklySchedule = WeeklySchedule::factory()->create([
        'week_start_date' => '2026-06-29',
        'week_end_date' => '2026-07-05',
        'status' => 'published',
    ]);
    WeeklyScheduleAssignment::factory()->create([
        'weekly_schedule_id' => $weeklySchedule->id,
        'employee_id' => $this->employee->id,
        'schedule_id' => $schedule->id,
        'day_of_week' => 3,
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
    ]);

    DailyOperatorReport::create([
        'employee_id' => $this->employee->id,
        'report_date' => '2026-07-01',
        'real_entry' => '2026-07-01 08:05:00',
        'scheduled_start' => '08:00:00',
        'scheduled_end' => '17:00:00',
    ]);

    $rows = $this->repository->getRawAbsenteeismData($this->filters);

    expect($rows)->toHaveCount(0);
});

it('filters repository data by team', function () {
    AbsenceReasonCode::create(['name' => 'Permiso', 'short_code' => 'P', 'is_excused' => true]);

    $otherTeam = Team::factory()->create(['name' => 'Otro']);
    $otherEmployee = Employee::factory()->create(['team_id' => $otherTeam->id]);

    ScheduleException::create([
        'employee_id' => $this->employee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-15 09:00:00'),
        'end_at' => Carbon::parse('2026-07-15 17:00:00'),
    ]);
    ScheduleException::create([
        'employee_id' => $otherEmployee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-16 09:00:00'),
        'end_at' => Carbon::parse('2026-07-16 17:00:00'),
    ]);

    $teamFilter = new ReportFilterDTO(
        dateFrom: '2026-07-01',
        dateTo: '2026-07-31',
        format: ReportFormatEnum::Pdf,
        teamId: (int) $this->team->id,
    );

    $rows = $this->repository->getLeavesData($teamFilter);

    expect($rows)->toHaveCount(1);
    expect($rows->first()->employeeName)->toBe('Juan Perez');
});

it('getTardinessData returns empty when no data', function () {
    $rows = $this->repository->getTardinessData($this->filters);

    expect($rows)->toHaveCount(0);
});

it('uses event dates for attendance summary instead of record creation date', function () {
    AbsenceReasonCode::create(['name' => 'Ausencia injustificada', 'short_code' => 'A.I.', 'is_excused' => false]);

    $schedule = Schedule::factory()->create();
    $weekly = WeeklySchedule::factory()->create([
        'week_start_date' => '2026-06-29',
        'week_end_date' => '2026-07-05',
        'status' => 'published',
    ]);

    WeeklyScheduleAssignment::factory()->create([
        'weekly_schedule_id' => $weekly->id,
        'employee_id' => $this->employee->id,
        'schedule_id' => $schedule->id,
        'day_of_week' => 3,
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
    ]);

    WeeklyScheduleAssignment::factory()->create([
        'weekly_schedule_id' => $weekly->id,
        'employee_id' => $this->employee->id,
        'schedule_id' => $schedule->id,
        'day_of_week' => 4,
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
    ]);

    $exception = ScheduleException::create([
        'employee_id' => $this->employee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-01 08:00:00'),
        'end_at' => Carbon::parse('2026-07-01 17:00:00'),
    ]);

    // El registro se creó después del período; el reporte debe usar la fecha del evento.
    $exception->forceFill(['created_at' => '2026-08-15 00:00:00'])->saveQuietly();

    $row = $this->repository->getAttendanceSummaryData($this->filters)
        ->firstWhere('entityName', 'Juan Perez');

    expect($row)->not->toBeNull();
    expect($row->totalScheduledDays)->toBe(2);
    expect($row->totalAbsences)->toBe(1);
    expect($row->attendanceRate)->toBe(50.0);
});

it('does not count tardiness as an unexcused absence', function () {
    AbsenceReasonCode::create(['name' => 'Tardanza injustificada', 'short_code' => 'T.I.', 'is_excused' => false]);

    ScheduleException::create([
        'employee_id' => $this->employee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-15 08:10:00'),
        'end_at' => Carbon::parse('2026-07-15 08:40:00'),
    ]);

    $row = $this->repository->getAttendanceSummaryData($this->filters)
        ->firstWhere('entityName', 'Juan Perez');

    expect($row->totalAbsences)->toBe(0);
    expect($row->totalTardiness)->toBe(1);
});

it('deduplicates tardiness from schedule exceptions and attendance incidents', function () {
    AbsenceReasonCode::create(['name' => 'Tardanza', 'short_code' => 'T.I.', 'is_excused' => false]);
    IncidentType::create(['code' => 'LATE', 'name' => 'Tardanza', 'is_active' => true]);

    ScheduleException::create([
        'employee_id' => $this->employee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-15 08:10:00'),
        'end_at' => Carbon::parse('2026-07-15 08:40:00'),
    ]);

    AttendanceIncident::create([
        'employee_id' => $this->employee->id,
        'incident_type_id' => IncidentType::first()->id,
        'incident_date' => '2026-07-15',
        'start_time' => '08:00:00',
        'end_time' => '08:25:00',
    ]);

    $rows = $this->repository->getTardinessData($this->filters);

    expect($rows)->toHaveCount(1);
    expect($rows->first()->minutesLate)->toBe(30);
    expect($rows->first()->actualLogin)->not->toBeNull();
});

it('clips vacation days to the selected period', function () {
    AbsenceReasonCode::create(['name' => 'Vacaciones', 'short_code' => 'V.', 'is_excused' => true]);

    ScheduleException::create([
        'employee_id' => $this->employee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-30 00:00:00'),
        'end_at' => Carbon::parse('2026-08-03 23:59:59'),
        'is_full_day' => true,
    ]);

    $row = $this->repository->getVacationsData($this->filters)->first();

    expect($row->daysTaken)->toBe(2);
});

it('calculates intraday activity duration and clips activities crossing midnight', function () {
    $activityType = ActivityType::create([
        'name' => 'Capacitación',
        'is_productive' => true,
    ]);

    IntradayActivity::create([
        'employee_id' => $this->employee->id,
        'activity_type_id' => $activityType->id,
        'time_range' => '[2026-07-01 09:00:00-05,2026-07-01 10:30:00-05)',
    ]);

    IntradayActivity::create([
        'employee_id' => $this->employee->id,
        'activity_type_id' => $activityType->id,
        'time_range' => '[2026-07-31 23:00:00-05,2026-08-01 01:00:00-05)',
    ]);

    $rows = $this->repository->getIntradayActivitiesData($this->filters);

    expect($rows)->toHaveCount(2);
    expect($rows->firstWhere('date', '2026-07-01')->totalMinutes)->toBe(90);
    expect($rows->firstWhere('date', '2026-07-31')->totalMinutes)->toBe(60);
    expect($rows->firstWhere('date', '2026-07-01')->startTime)->toBe('09:00');
    expect($rows->firstWhere('date', '2026-07-01')->endTime)->toBe('10:30');

    $period = $this->repository->getPeriodActivitiesData($this->filters);
    expect($period->sum('totalMinutes'))->toBe(150);
});

it('builds fixed 30-minute volume buckets with hold time included in AHT', function () {
    $queue = CallQueue::create(['name' => 'Soporte', 'is_active' => true]);

    CallRecord::create([
        'cisco_call_id' => 'c1',
        'queue_id' => $queue->id,
        'employee_id' => $this->employee->id,
        'ivr_started_at' => '2026-07-15 10:05:00',
        'contact_disposition' => 2,
        'talk_time' => 60,
        'hold_time' => 10,
        'work_time' => 20,
        'queue_time' => 5,
        'phone_number' => '3000000001',
    ]);

    CallRecord::create([
        'cisco_call_id' => 'c2',
        'queue_id' => $queue->id,
        'employee_id' => $this->employee->id,
        'ivr_started_at' => '2026-07-15 10:35:00',
        'contact_disposition' => 2,
        'talk_time' => 60,
        'hold_time' => 10,
        'work_time' => 20,
        'queue_time' => 5,
        'phone_number' => '3000000002',
    ]);

    CallRecord::create([
        'cisco_call_id' => 'c3',
        'queue_id' => $queue->id,
        'employee_id' => $this->employee->id,
        'ivr_started_at' => '2026-07-15 11:00:00',
        'contact_disposition' => 1,
        'talk_time' => 0,
        'hold_time' => 0,
        'work_time' => 0,
        'queue_time' => 30,
        'phone_number' => '3000000003',
    ]);

    $rows = $this->repository->getVolumeByIntervalData($this->filters);

    expect($rows)->toHaveCount(3);
    expect($rows->firstWhere('interval', '2026-07-15 10:00')->offered)->toBe(1);
    expect($rows->firstWhere('interval', '2026-07-15 10:00')->aht)->toBe(90.0);
    expect($rows->firstWhere('interval', '2026-07-15 10:30')->offered)->toBe(1);
    expect($rows->firstWhere('interval', '2026-07-15 11:00')->abandoned)->toBe(1);
});

it('uses weighted AHT, occupancy and adherence for performance reports', function () {
    DailyOperatorReport::create([
        'employee_id' => $this->employee->id,
        'report_date' => '2026-07-01',
        'scheduled_start' => '08:00:00',
        'scheduled_end' => '16:00:00',
        'talk_seconds' => 100,
        'ready_seconds' => 100,
        'acw_seconds' => 100,
        'reserved_seconds' => 0,
        'total_talk_seconds' => 100,
        'total_hold_seconds' => 0,
        'total_work_seconds' => 100,
        'handled_calls' => 10,
        'occupancy_pct' => 50,
        'adherence_pct' => 100,
    ]);

    DailyOperatorReport::create([
        'employee_id' => $this->employee->id,
        'report_date' => '2026-07-02',
        'scheduled_start' => '08:00:00',
        'scheduled_end' => '12:00:00',
        'talk_seconds' => 9000,
        'ready_seconds' => 100,
        'acw_seconds' => 900,
        'reserved_seconds' => 0,
        'total_talk_seconds' => 9000,
        'total_hold_seconds' => 0,
        'total_work_seconds' => 900,
        'handled_calls' => 90,
        'occupancy_pct' => 90,
        'adherence_pct' => 50,
    ]);

    $noCallEmployee = Employee::factory()->create([
        'team_id' => $this->team->id,
        'first_name' => 'Sin',
        'last_name' => 'Llamadas',
    ]);

    DailyOperatorReport::create([
        'employee_id' => $noCallEmployee->id,
        'report_date' => '2026-07-01',
        'handled_calls' => 0,
        'occupancy_pct' => 100,
        'adherence_pct' => 100,
    ]);

    $agent = $this->repository->getAgentPerformanceData($this->filters)
        ->firstWhere('employeeName', 'Juan Perez');

    expect($agent->callsHandled)->toBe(100);
    expect($agent->aht)->toBe(101.0);
    expect(round($agent->occupancy, 2))->toBe(88.83);

    $team = $this->repository->getTeamPerformanceData($this->filters)->first();

    expect($team->totalCalls)->toBe(100);
    expect($team->avgAht)->toBe(101.0);
    expect(round($team->avgOccupancy, 2))->toBe(88.83);
    expect(round($team->avgAdherence, 2))->toBe(83.33);

    $ranking = $this->repository->getRankingData($this->filters);

    expect($ranking)->toHaveCount(1);
    expect($ranking->first()->employeeName)->toBe('Juan Perez');
    expect($ranking->first()->score)->toBeGreaterThan(0);
    expect($ranking->first()->score)->toBeLessThanOrEqual(100);
});

it('clips exception summary minutes to the selected period', function () {
    AbsenceReasonCode::create(['name' => 'Vacaciones', 'short_code' => 'V.', 'is_excused' => true]);

    ScheduleException::create([
        'employee_id' => $this->employee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-30 00:00:00'),
        'end_at' => Carbon::parse('2026-08-03 23:59:59'),
        'is_full_day' => true,
    ]);

    $row = $this->repository->getExceptionSummaryData($this->filters)
        ->firstWhere('shortCode', 'V.');

    expect($row->totalOccurrences)->toBe(1);
    expect($row->totalMinutesLost)->toBe(2880);
    expect($row->employeesAffected)->toBe(1);
});

it('aggregates the interval chart across queues', function () {
    $queueA = CallQueue::create(['name' => 'Cola A', 'is_active' => true]);
    $queueB = CallQueue::create(['name' => 'Cola B', 'is_active' => true]);

    foreach ([$queueA, $queueB] as $index => $queue) {
        CallRecord::create([
            'cisco_call_id' => 'chart-'.$index,
            'queue_id' => $queue->id,
            'ivr_started_at' => '2026-07-15 10:05:00',
            'contact_disposition' => 2,
            'talk_time' => 60,
            'hold_time' => 0,
            'work_time' => 30,
            'queue_time' => 5,
            'phone_number' => '30000000'.$index,
        ]);
    }

    $result = app(FetchReportDataAction::class)->execute('volume', 'interval', $this->filters);

    expect($result->chartConfig['data']['categories'])->toBe(['2026-07-15 10:00']);
    expect($result->chartConfig['data']['series'][0]['data'])->toBe([2]);
});

it('persists queue hold seconds so volume AHT remains consistent end to end', function () {
    $queue = CallQueue::create(['name' => 'Soporte', 'is_active' => true]);

    CallRecord::create([
        'cisco_call_id' => 'hold-1',
        'queue_id' => $queue->id,
        'ivr_started_at' => '2026-07-15 10:00:00',
        'contact_disposition' => 2,
        'talk_time' => 60,
        'hold_time' => 15,
        'work_time' => 20,
        'queue_time' => 5,
        'phone_number' => '3000000001',
    ]);

    app(CalculateDailyMetricsAction::class)->execute('2026-07-15');

    $metric = QueueDailyMetric::where('queue_id', $queue->id)
        ->whereDate('metric_date', '2026-07-15')
        ->first();

    expect($metric)->not->toBeNull();
    expect($metric->total_hold_seconds)->toBe(15);

    $row = $this->repository->getVolumeDetailData($this->filters)->first();

    expect($row->aht)->toBe(95.0);
});

it('does not hide a scheduled absence because of a partial leave', function () {
    AbsenceReasonCode::create(['name' => 'Permiso parcial', 'short_code' => 'P', 'is_excused' => true]);

    $schedule = Schedule::factory()->create();
    $weekly = WeeklySchedule::factory()->create([
        'week_start_date' => '2026-06-29',
        'week_end_date' => '2026-07-05',
        'status' => 'published',
    ]);

    WeeklyScheduleAssignment::factory()->create([
        'weekly_schedule_id' => $weekly->id,
        'employee_id' => $this->employee->id,
        'schedule_id' => $schedule->id,
        'day_of_week' => 3,
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
    ]);

    ScheduleException::create([
        'employee_id' => $this->employee->id,
        'absence_reason_code_id' => AbsenceReasonCode::first()->id,
        'start_at' => Carbon::parse('2026-07-01 09:00:00'),
        'end_at' => Carbon::parse('2026-07-01 10:00:00'),
        'is_full_day' => false,
    ]);

    $rows = $this->repository->getRawAbsenteeismData($this->filters);

    expect($rows)->toHaveCount(1);
});
