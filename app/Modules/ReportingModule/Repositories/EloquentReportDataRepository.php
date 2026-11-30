<?php

declare(strict_types=1);

namespace App\Modules\ReportingModule\Repositories;

use App\Modules\ConnectModule\Enums\ContactDisposition;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\OperationsModule\Models\AgentDailyMetric;
use App\Modules\OperationsModule\Models\AttendanceIncident;
use App\Modules\OperationsModule\Models\QueueDailyMetric;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\ReportingModule\DTOs\AbsenteeismRowDTO;
use App\Modules\ReportingModule\DTOs\AgentPerformanceRowDTO;
use App\Modules\ReportingModule\DTOs\AhtRowDTO;
use App\Modules\ReportingModule\DTOs\AttendanceSummaryRowDTO;
use App\Modules\ReportingModule\DTOs\ExceptionSummaryRowDTO;
use App\Modules\ReportingModule\DTOs\IntradayActivityRowDTO;
use App\Modules\ReportingModule\DTOs\LeaveRowDTO;
use App\Modules\ReportingModule\DTOs\PeriodActivityRowDTO;
use App\Modules\ReportingModule\DTOs\RankingRowDTO;
use App\Modules\ReportingModule\DTOs\ReportFilterDTO;
use App\Modules\ReportingModule\DTOs\TardinessRowDTO;
use App\Modules\ReportingModule\DTOs\TeamPerformanceRowDTO;
use App\Modules\ReportingModule\DTOs\VacationRowDTO;
use App\Modules\ReportingModule\DTOs\VolumeIntervalRowDTO;
use App\Modules\ReportingModule\DTOs\VolumeRowDTO;
use App\Modules\ReportingModule\Policies\ReportPolicy;
use App\Modules\WfmModule\Models\AbsenceReasonCode;
use App\Modules\WfmModule\Models\DailyOperatorReport;
use App\Modules\WfmModule\Models\IntradayActivity;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Shared\Support\Metrics\ServiceQualityMetrics;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentReportDataRepository
{
    private const int INTERVAL_MINUTES = 30;

    private const array LEAVE_REASON_CODES = [
        'L.', 'P', 'R', 'R.P.', 'D.',
        'P.T.', 'T.C.', 'T.E.', 'S.D',
        'C.A', 'T.A', 'C.A 7', 'C.M.', 'S.C.',
    ];

    private const array LATENESS_REASON_CODES = ['T.I.', 'T.J.'];

    public function getRawAbsenteeismData(ReportFilterDTO $filters): Collection
    {
        $filters = $this->resolveScopedFilters($filters);

        $rows = DB::table('weekly_schedule_assignments', 'wsa')
            ->join('weekly_schedules AS ws', 'ws.id', '=', 'wsa.weekly_schedule_id')
            ->join('employees AS e', 'e.id', '=', 'wsa.employee_id')
            ->leftJoin('teams AS t', 't.id', '=', 'e.team_id')
            ->leftJoin('daily_operator_reports AS dor', function ($join): void {
                $join->on('dor.employee_id', '=', 'e.id')
                    ->whereRaw('dor.report_date = (ws.week_start_date + (wsa.day_of_week - 1)::int)')
                    ->whereNotNull('dor.real_entry');
            })
            ->leftJoin('schedule_exceptions AS se', function ($join): void {
                $join->on('se.employee_id', '=', 'e.id')
                    ->whereRaw('se.start_at::date <= (ws.week_start_date + (wsa.day_of_week - 1)::int)')
                    ->whereRaw('se.end_at::date >= (ws.week_start_date + (wsa.day_of_week - 1)::int)')
                    ->where(function ($query): void {
                        $query->where('se.is_full_day', true)
                            ->orWhere(function ($query): void {
                                $query->whereRaw('se.start_at::time <= wsa.start_time')
                                    ->whereRaw('se.end_at::time >= wsa.end_time');
                            });
                    });
            })
            ->where('ws.status', 'published')
            ->where('wsa.is_replaced', false)
            ->whereNotNull('wsa.start_time')
            ->whereNotNull('wsa.end_time')
            ->whereRaw('(ws.week_start_date + (wsa.day_of_week - 1)::int) >= ?', [$filters->dateFrom])
            ->whereRaw('(ws.week_start_date + (wsa.day_of_week - 1)::int) <= ?', [$filters->dateTo])
            ->whereNull('dor.id')
            ->whereNull('se.id');

        if ($filters->teamId !== null) {
            $rows->where('e.team_id', $filters->teamId);
        }

        if ($filters->employeeId !== null) {
            $rows->where('e.id', $filters->employeeId);
        }

        $this->applyOrganizationalScope($rows, $filters, 'e.id', '(ws.week_start_date + (wsa.day_of_week - 1)::int)');

        $result = $rows
            ->select([
                'e.id as employee_id',
                DB::raw("CONCAT(e.first_name, ' ', e.last_name) as employee_name"),
                'e.employee_number',
                't.name as team_name',
                DB::raw('(ws.week_start_date + (wsa.day_of_week - 1)::int)::date as date'),
                DB::raw("'scheduled_absence' as origin_type"),
                DB::raw("'Sin inicio de sesión' as cause_name"),
                DB::raw('false as is_justified'),
                DB::raw('false as is_full_day'),
                'wsa.start_time',
                'wsa.end_time',
                DB::raw('EXTRACT(EPOCH FROM wsa.end_time - wsa.start_time) / 60 as minutes_absent'),
                DB::raw('NULL::text as remarks'),
            ])
            ->orderBy('date')
            ->orderBy('employee_name')
            ->distinct()
            ->get();

        return $result->map(fn (object $row): AbsenteeismRowDTO => new AbsenteeismRowDTO(
            employeeId: (int) $row->employee_id,
            employeeName: $row->employee_name,
            employeeNumber: $row->employee_number,
            teamName: $row->team_name,
            date: $row->date,
            originType: $row->origin_type,
            causeName: $row->cause_name,
            isJustified: (bool) $row->is_justified,
            isFullDay: (bool) $row->is_full_day,
            startAt: $row->start_time ? (string) $row->start_time : null,
            endAt: $row->end_time ? (string) $row->end_time : null,
            minutesAbsent: $row->minutes_absent !== null ? (int) round((float) $row->minutes_absent) : null,
            remarks: $row->remarks,
        ));
    }

    public function getTardinessData(ReportFilterDTO $filters): Collection
    {
        $scheduleExceptions = $this->baseTardinessQuery($filters);

        $attendanceIncidents = AttendanceIncident::query()
            ->select([
                'employees.id as employee_id',
                DB::raw("CONCAT(employees.first_name, ' ', employees.last_name) as employee_name"),
                'employees.employee_number',
                'teams.name as team_name',
                'attendance_incidents.incident_date as date',
                DB::raw('NULL::time as start_at'),
                'attendance_incidents.start_time as actual_start',
                DB::raw('EXTRACT(EPOCH FROM attendance_incidents.end_time - attendance_incidents.start_time) / 60 as minutes_late'),
                DB::raw('NULL::text as cause_name'),
                DB::raw("'Tardanza' as incident_type"),
                'attendance_incidents.user_comment as justification',
            ])
            ->join('employees', 'employees.id', '=', 'attendance_incidents.employee_id')
            ->leftJoin('teams', 'teams.id', '=', 'employees.team_id')
            ->join('incident_types', 'incident_types.id', '=', 'attendance_incidents.incident_type_id')
            ->where('incident_types.code', 'LATE')
            ->whereDate('attendance_incidents.incident_date', '>=', $filters->dateFrom)
            ->whereDate('attendance_incidents.incident_date', '<=', $filters->dateTo);

        $scheduleExceptions = $this->applyBaseFilters($scheduleExceptions, $filters);
        $attendanceIncidents = $this->applyBaseFilters($attendanceIncidents, $filters);

        $union = $scheduleExceptions->unionAll($attendanceIncidents);

        $rows = $union->orderBy('date')->orderBy('employee_name')->get();

        return $rows
            ->map(fn (object $row): TardinessRowDTO => new TardinessRowDTO(
                employeeId: (int) $row->employee_id,
                employeeName: $row->employee_name,
                employeeNumber: $row->employee_number,
                teamName: $row->team_name,
                date: $row->date,
                scheduledStart: $row->start_at !== null ? (string) $row->start_at : null,
                actualLogin: $row->actual_start !== null ? (string) $row->actual_start : null,
                minutesLate: isset($row->minutes_late) ? (int) round((float) $row->minutes_late) : (isset($row->minutes_absent) ? (int) round((float) $row->minutes_absent) : null),
                incidentType: $row->cause_name ?? $row->incident_type ?? null,
                justification: $row->justification ?? $row->remarks ?? null,
            ))
            ->groupBy(fn (TardinessRowDTO $row): string => $row->employeeId.'|'.$row->date)
            ->map(function (Collection $group): TardinessRowDTO {
                /** @var TardinessRowDTO $preferred */
                $preferred = $group->first(fn (TardinessRowDTO $row): bool => $row->actualLogin !== null)
                    ?? $group->first();

                $minutesLate = $group->max(fn (TardinessRowDTO $row): int => $row->minutesLate ?? 0);

                return new TardinessRowDTO(
                    employeeId: $preferred->employeeId,
                    employeeName: $preferred->employeeName,
                    employeeNumber: $preferred->employeeNumber,
                    teamName: $preferred->teamName,
                    date: $preferred->date,
                    scheduledStart: $preferred->scheduledStart,
                    actualLogin: $preferred->actualLogin,
                    minutesLate: $minutesLate > 0 ? $minutesLate : $preferred->minutesLate,
                    incidentType: $preferred->incidentType,
                    justification: $preferred->justification,
                );
            })
            ->values()
            ->sortBy(fn (TardinessRowDTO $row): string => $row->date.'|'.$row->employeeName)
            ->values();
    }

    public function getLeavesData(ReportFilterDTO $filters): Collection
    {
        $query = $this->baseAbsenceQuery($filters)
            ->whereIn('absence_reason_codes.short_code', self::LEAVE_REASON_CODES);

        $query = $this->applyBaseFilters($query, $filters);

        $rows = $query->orderBy('date')->orderBy('employee_name')->get();

        return $rows->map(fn (object $row): LeaveRowDTO => new LeaveRowDTO(
            employeeId: (int) $row->employee_id,
            employeeName: $row->employee_name,
            employeeNumber: $row->employee_number,
            teamName: $row->team_name,
            date: $row->date,
            leaveType: $row->cause_name,
            isExcused: true,
            status: 'approved',
            minutes: $row->minutes_absent !== null ? (int) round((float) $row->minutes_absent) : null,
            remarks: $row->remarks,
        ));
    }

    public function getVacationsData(ReportFilterDTO $filters): Collection
    {
        $rows = ScheduleException::query()
            ->select([
                'employees.id as employee_id',
                DB::raw("CONCAT(employees.first_name, ' ', employees.last_name) as employee_name"),
                'employees.employee_number',
                'teams.name as team_name',
                DB::raw('schedule_exceptions.start_at::date as start_date'),
                DB::raw('schedule_exceptions.end_at::date as end_date'),
                'schedule_exceptions.remarks',
            ])
            ->selectRaw(
                '(LEAST(schedule_exceptions.end_at::date, ?::date) - GREATEST(schedule_exceptions.start_at::date, ?::date) + 1) as days_taken',
                [$filters->dateTo, $filters->dateFrom],
            )
            ->join('employees', 'employees.id', '=', 'schedule_exceptions.employee_id')
            ->leftJoin('teams', 'teams.id', '=', 'employees.team_id')
            ->join('absence_reason_codes', 'absence_reason_codes.id', '=', 'schedule_exceptions.absence_reason_code_id')
            ->where('absence_reason_codes.short_code', 'V.')
            ->whereDate('schedule_exceptions.start_at', '<=', $filters->dateTo)
            ->whereDate('schedule_exceptions.end_at', '>=', $filters->dateFrom);

        $rows = $this->applyBaseFilters($rows, $filters);

        $result = $rows->orderBy('start_date')->orderBy('employee_name')->get();

        return $result->map(fn (object $row): VacationRowDTO => new VacationRowDTO(
            employeeId: (int) $row->employee_id,
            employeeName: $row->employee_name,
            employeeNumber: $row->employee_number,
            teamName: $row->team_name,
            startDate: $row->start_date,
            endDate: $row->end_date,
            daysTaken: max(1, (int) $row->days_taken),
            remarks: $row->remarks,
        ));
    }

    public function getAttendanceSummaryData(ReportFilterDTO $filters): Collection
    {
        $filters = $this->resolveScopedFilters($filters);

        $employeesQuery = Employee::query()
            ->select(['id', 'first_name', 'last_name', 'team_id'])
            ->when($filters->teamId, fn (Builder $query) => $query->where('team_id', $filters->teamId))
            ->when($filters->employeeId, fn (Builder $query) => $query->where('id', $filters->employeeId))
            ->with('team:id,name');

        $this->applyOrganizationalScope($employeesQuery, $filters, 'employees.id', '?::date', [$filters->dateTo]);
        $employees = $employeesQuery->get();

        $scheduledDays = $this->scheduledDaysByEmployee($filters);
        $absenceDays = $this->exceptionDaysByEmployee($filters, isExcused: false, excludeLateness: true);
        $leaveCounts = $this->exceptionOccurrencesByEmployee($filters, self::LEAVE_REASON_CODES);
        $vacationDays = $this->exceptionDaysByEmployee($filters, shortCodes: ['V.']);
        $tardinessDays = $this->tardinessDaysByEmployee($filters);

        return $employees->map(function (Employee $employee) use ($scheduledDays, $absenceDays, $leaveCounts, $vacationDays, $tardinessDays): AttendanceSummaryRowDTO {
            $scheduled = $scheduledDays[$employee->id] ?? 0;
            $absences = $absenceDays[$employee->id] ?? 0;
            $tardiness = $tardinessDays[$employee->id] ?? 0;

            return new AttendanceSummaryRowDTO(
                entityName: $employee->full_name,
                entityType: 'employee',
                totalScheduledDays: $scheduled,
                totalAbsences: $absences,
                totalTardiness: $tardiness,
                totalLeaves: $leaveCounts[$employee->id] ?? 0,
                totalVacationDays: $vacationDays[$employee->id] ?? 0,
                attendanceRate: $scheduled > 0
                    ? round(max(0.0, min(100.0, (($scheduled - $absences) / $scheduled) * 100)), 1)
                    : 0.0,
                tardinessRate: $scheduled > 0
                    ? round(min(100.0, ($tardiness / $scheduled) * 100), 1)
                    : 0.0,
            );
        });
    }

    public function getExceptionSummaryData(ReportFilterDTO $filters): Collection
    {
        $rangeStart = Carbon::parse($filters->dateFrom)->startOfDay()->toIso8601String();
        $rangeEnd = Carbon::parse($filters->dateTo)->addDay()->startOfDay()->toIso8601String();

        $exceptions = DB::table('schedule_exceptions as se')
            ->join('employees as e', 'e.id', '=', 'se.employee_id')
            ->where('se.start_at', '<', $rangeEnd)
            ->where('se.end_at', '>=', $rangeStart)
            ->when($filters->teamId !== null, fn ($query) => $query->where('e.team_id', $filters->teamId))
            ->when($filters->employeeId !== null, fn ($query) => $query->where('se.employee_id', $filters->employeeId))
            ->select('se.absence_reason_code_id')
            ->selectRaw('COUNT(*) as total_occurrences')
            ->selectRaw(
                'COALESCE(SUM(GREATEST(0, EXTRACT(EPOCH FROM (LEAST(se.end_at, ?::timestamptz) - GREATEST(se.start_at, ?::timestamptz))) / 60)), 0) as total_minutes_lost',
                [$rangeEnd, $rangeStart],
            )
            ->selectRaw('COUNT(DISTINCT se.employee_id) as employees_affected')
            ->groupBy('se.absence_reason_code_id');

        return AbsenceReasonCode::query()
            ->leftJoinSub($exceptions, 'exception_totals', 'exception_totals.absence_reason_code_id', '=', 'absence_reason_codes.id')
            ->select([
                'absence_reason_codes.name',
                'absence_reason_codes.short_code',
                'absence_reason_codes.is_excused',
            ])
            ->selectRaw('COALESCE(exception_totals.total_occurrences, 0) as total_occurrences')
            ->selectRaw('COALESCE(exception_totals.total_minutes_lost, 0) as total_minutes_lost')
            ->selectRaw('COALESCE(exception_totals.employees_affected, 0) as employees_affected')
            ->orderByDesc('total_occurrences')
            ->orderBy('absence_reason_codes.name')
            ->get()
            ->map(fn (object $row): ExceptionSummaryRowDTO => new ExceptionSummaryRowDTO(
                causeName: $row->name,
                shortCode: $row->short_code,
                isExcused: (bool) $row->is_excused,
                totalOccurrences: (int) $row->total_occurrences,
                totalMinutesLost: (int) round((float) $row->total_minutes_lost),
                employeesAffected: (int) $row->employees_affected,
            ));
    }

    public function getIntradayActivitiesData(ReportFilterDTO $filters): Collection
    {
        $rangeStart = Carbon::parse($filters->dateFrom)->startOfDay()->toIso8601String();
        $rangeEnd = Carbon::parse($filters->dateTo)->addDay()->startOfDay()->toIso8601String();
        $timezone = (string) config('app.timezone');

        $query = IntradayActivity::query()
            ->select([
                'employees.id as employee_id',
                DB::raw("CONCAT(employees.first_name, ' ', employees.last_name) as employee_name"),
                DB::raw('activity_types.name as activity_name'),
                'activity_types.is_productive',
                'intraday_activities.notes',
            ])
            ->selectRaw("to_char(LOWER(intraday_activities.time_range) AT TIME ZONE ?, 'YYYY-MM-DD') as activity_date", [$timezone])
            ->selectRaw("to_char(LOWER(intraday_activities.time_range) AT TIME ZONE ?, 'HH24:MI') as start_time", [$timezone])
            ->selectRaw("to_char(UPPER(intraday_activities.time_range) AT TIME ZONE ?, 'HH24:MI') as end_time", [$timezone])
            ->selectRaw(
                'GREATEST(0, EXTRACT(EPOCH FROM (LEAST(UPPER(intraday_activities.time_range), ?::timestamptz) - GREATEST(LOWER(intraday_activities.time_range), ?::timestamptz))) / 60) as total_minutes',
                [$rangeEnd, $rangeStart],
            )
            ->join('employees', 'employees.id', '=', 'intraday_activities.employee_id')
            ->join('activity_types', 'activity_types.id', '=', 'intraday_activities.activity_type_id')
            ->whereRaw(
                "intraday_activities.time_range && tstzrange(?::timestamptz, ?::timestamptz, '[)')",
                [$rangeStart, $rangeEnd],
            );

        if ($filters->employeeId !== null) {
            $query->where('intraday_activities.employee_id', $filters->employeeId);
        }

        if ($filters->teamId !== null) {
            $query->where('employees.team_id', $filters->teamId);
        }

        $this->applyOrganizationalScope($query, $filters, 'daily_operator_reports.employee_id', 'daily_operator_reports.report_date');

        return $query->orderBy('start_time')->orderBy('employee_name')->get()
            ->map(fn (object $row): IntradayActivityRowDTO => new IntradayActivityRowDTO(
                employeeId: (int) $row->employee_id,
                employeeName: $row->employee_name,
                date: $row->activity_date,
                startTime: $row->start_time,
                endTime: $row->end_time,
                totalMinutes: (int) round((float) $row->total_minutes),
                activityName: $row->activity_name,
                isProductive: (bool) $row->is_productive,
                notes: $row->notes,
            ));
    }

    public function getPeriodActivitiesData(ReportFilterDTO $filters): Collection
    {
        $rangeStart = Carbon::parse($filters->dateFrom)->startOfDay()->toIso8601String();
        $rangeEnd = Carbon::parse($filters->dateTo)->addDay()->startOfDay()->toIso8601String();

        $query = IntradayActivity::query()
            ->select([
                DB::raw("CONCAT(employees.first_name, ' ', employees.last_name) as entity_name"),
                DB::raw("'employee' as entity_type"),
                'activity_types.name as activity_name',
                'activity_types.is_productive',
            ])
            ->selectRaw(
                'SUM(GREATEST(0, EXTRACT(EPOCH FROM (LEAST(UPPER(intraday_activities.time_range), ?::timestamptz) - GREATEST(LOWER(intraday_activities.time_range), ?::timestamptz))) / 60)) as total_minutes',
                [$rangeEnd, $rangeStart],
            )
            ->join('employees', 'employees.id', '=', 'intraday_activities.employee_id')
            ->join('activity_types', 'activity_types.id', '=', 'intraday_activities.activity_type_id')
            ->whereRaw(
                "intraday_activities.time_range && tstzrange(?::timestamptz, ?::timestamptz, '[)')",
                [$rangeStart, $rangeEnd],
            )
            ->groupBy('employees.id', 'activity_types.id', 'activity_types.name', 'activity_types.is_productive')
            ->orderByDesc('total_minutes');

        if ($filters->employeeId !== null) {
            $query->where('intraday_activities.employee_id', $filters->employeeId);
        }

        if ($filters->teamId !== null) {
            $query->where('employees.team_id', $filters->teamId);
        }

        $this->applyOrganizationalScope($query, $filters, 'daily_operator_reports.employee_id', 'daily_operator_reports.report_date');

        return $query->get()->map(fn (object $row): PeriodActivityRowDTO => new PeriodActivityRowDTO(
            entityName: $row->entity_name,
            entityType: $row->entity_type,
            activityName: $row->activity_name,
            totalMinutes: (int) round((float) $row->total_minutes),
            isProductive: (bool) $row->is_productive,
        ));
    }

    public function getAhtDetailData(ReportFilterDTO $filters): Collection
    {
        $query = AgentDailyMetric::query()
            ->select([
                DB::raw("CONCAT(employees.first_name, ' ', employees.last_name) as agent_name"),
                DB::raw("'N/A' as queue_name"), // Historically mapped to csq_name, but we don't have queue dist here easily, or we can use empty
                DB::raw('agent_daily_metrics.metric_date as date'),
                DB::raw('SUM(agent_daily_metrics.handled_calls) as calls_handled'),
                DB::raw('SUM(agent_daily_metrics.talk_seconds) / NULLIF(SUM(agent_daily_metrics.handled_calls), 0) as avg_talk_time'),
                DB::raw('SUM(agent_daily_metrics.work_seconds) / NULLIF(SUM(agent_daily_metrics.handled_calls), 0) as avg_work_time'),
                DB::raw('SUM(agent_daily_metrics.hold_seconds) / NULLIF(SUM(agent_daily_metrics.handled_calls), 0) as avg_hold_time'),
                DB::raw('SUM(agent_daily_metrics.talk_seconds + agent_daily_metrics.work_seconds + agent_daily_metrics.hold_seconds) / NULLIF(SUM(agent_daily_metrics.handled_calls), 0) as aht'),
                DB::raw('NULL::numeric as min_aht'),
                DB::raw('NULL::numeric as max_aht'),
                DB::raw('NULL as aht_goal'), // Queues have goals, agents generally don't directly here
            ])
            ->join('employees', 'employees.id', '=', 'agent_daily_metrics.employee_id')
            ->whereDate('agent_daily_metrics.metric_date', '>=', $filters->dateFrom)
            ->whereDate('agent_daily_metrics.metric_date', '<=', $filters->dateTo)
            ->groupBy(
                'employees.id',
                'employees.first_name',
                'employees.last_name',
                'agent_daily_metrics.metric_date'
            )
            ->orderBy('date');

        if ($filters->employeeId !== null) {
            $query->where('agent_daily_metrics.employee_id', $filters->employeeId);
        }

        if ($filters->teamId !== null) {
            $query->whereHas('employee', fn (Builder $q) => $q->where('team_id', $filters->teamId));
        }

        return $query->get()->map(fn (object $row): AhtRowDTO => new AhtRowDTO(
            agentName: $row->agent_name,
            queueName: $row->queue_name,
            date: $row->date,
            callsHandled: (int) $row->calls_handled,
            avgTalkTime: (float) ($row->avg_talk_time ?? 0),
            avgWorkTime: (float) ($row->avg_work_time ?? 0),
            avgHoldTime: (float) ($row->avg_hold_time ?? 0),
            aht: (float) ($row->aht ?? 0),
            ahtGoal: null,
            deviation: null,
            minAht: $row->min_aht !== null ? (float) $row->min_aht : null,
            maxAht: $row->max_aht !== null ? (float) $row->max_aht : null,
        ));
    }

    public function getAhtSummaryData(ReportFilterDTO $filters): Collection
    {
        $query = QueueDailyMetric::query()
            ->select([
                'call_queues.name as queue_name',
                'queue_daily_metrics.metric_date as date',
                DB::raw('SUM(queue_daily_metrics.handled_calls) as calls_handled'),
                DB::raw('SUM(queue_daily_metrics.total_talk_seconds + queue_daily_metrics.total_hold_seconds + queue_daily_metrics.total_work_seconds) / NULLIF(SUM(queue_daily_metrics.handled_calls), 0) as aht'),
                DB::raw('SUM(queue_daily_metrics.total_talk_seconds) / NULLIF(SUM(queue_daily_metrics.handled_calls), 0) as avg_talk_time'),
                DB::raw('SUM(queue_daily_metrics.total_work_seconds) / NULLIF(SUM(queue_daily_metrics.handled_calls), 0) as avg_work_time'),
                DB::raw('SUM(queue_daily_metrics.total_hold_seconds) / NULLIF(SUM(queue_daily_metrics.handled_calls), 0) as avg_hold_time'),
                'call_queues.aht_goal',
            ])
            ->join('call_queues', 'call_queues.id', '=', 'queue_daily_metrics.queue_id')
            ->whereDate('queue_daily_metrics.metric_date', '>=', $filters->dateFrom)
            ->whereDate('queue_daily_metrics.metric_date', '<=', $filters->dateTo)
            ->groupBy(
                'call_queues.id',
                'call_queues.name',
                'queue_daily_metrics.metric_date',
                'call_queues.aht_goal',
            )
            ->orderBy('date')
            ->orderBy('queue_name');

        if ($filters->queueId !== null) {
            $query->where('queue_daily_metrics.queue_id', $filters->queueId);
        }

        return $query->get()->map(fn (object $row): AhtRowDTO => new AhtRowDTO(
            agentName: '—',
            queueName: $row->queue_name,
            date: $row->date,
            callsHandled: (int) $row->calls_handled,
            avgTalkTime: (float) ($row->avg_talk_time ?? 0),
            avgWorkTime: (float) ($row->avg_work_time ?? 0),
            avgHoldTime: (float) ($row->avg_hold_time ?? 0),
            aht: (float) ($row->aht ?? 0),
            ahtGoal: $row->aht_goal !== null ? (int) $row->aht_goal : null,
            deviation: $row->aht !== null && $row->aht_goal !== null ? (float) ($row->aht - $row->aht_goal) : null,
        ));
    }

    public function getVolumeDetailData(ReportFilterDTO $filters): Collection
    {
        $query = QueueDailyMetric::query()
            ->select([
                'call_queues.name as queue_name',
                'queue_daily_metrics.metric_date as date',
                DB::raw('SUM(queue_daily_metrics.offered_calls) as received'),
                DB::raw('SUM(queue_daily_metrics.handled_calls) as handled'),
                DB::raw('SUM(queue_daily_metrics.abandoned_calls) as abandoned'),
                DB::raw('SUM(queue_daily_metrics.total_talk_seconds + queue_daily_metrics.total_hold_seconds + queue_daily_metrics.total_work_seconds) / NULLIF(SUM(queue_daily_metrics.handled_calls), 0) as aht'),
                DB::raw('SUM(queue_daily_metrics.total_wait_seconds) / NULLIF(SUM(queue_daily_metrics.handled_calls), 0) as asa'),
                DB::raw('MAX(queue_daily_metrics.max_wait_seconds) as max_wait_time'),
                DB::raw('MIN(queue_daily_metrics.min_wait_seconds) as min_wait_time'),
                DB::raw('SUM(queue_daily_metrics.total_abandon_seconds) / NULLIF(SUM(queue_daily_metrics.abandoned_calls), 0) as avg_abandon_time'),
                DB::raw('SUM(queue_daily_metrics.sl_calls) as sl_count'),
            ])
            ->join('call_queues', 'call_queues.id', '=', 'queue_daily_metrics.queue_id')
            ->whereDate('queue_daily_metrics.metric_date', '>=', $filters->dateFrom)
            ->whereDate('queue_daily_metrics.metric_date', '<=', $filters->dateTo)
            ->groupBy('call_queues.id', 'call_queues.name', 'queue_daily_metrics.metric_date')
            ->orderBy('date')
            ->orderBy('queue_name');

        if ($filters->queueId !== null) {
            $query->where('queue_daily_metrics.queue_id', $filters->queueId);
        }

        return $query->get()->map(fn (object $row): VolumeRowDTO => new VolumeRowDTO(
            queueName: $row->queue_name,
            date: $row->date,
            received: (int) $row->received,
            handled: (int) $row->handled,
            abandoned: (int) $row->abandoned,
            abandonmentRate: ServiceQualityMetrics::abandonmentRate((int) $row->abandoned, (int) $row->received),
            aht: $row->aht !== null ? (float) $row->aht : null,
            asa: $row->asa !== null ? (float) $row->asa : null,
            maxWaitTime: $row->max_wait_time !== null ? (int) $row->max_wait_time : null,
            minWaitTime: $row->min_wait_time !== null ? (int) $row->min_wait_time : null,
            avgAbandonTime: $row->avg_abandon_time !== null ? (float) $row->avg_abandon_time : null,
            slaPercentage: ServiceQualityMetrics::serviceLevel((int) $row->sl_count, (int) $row->received),
        ));
    }

    public function getVolumeByIntervalData(ReportFilterDTO $filters): Collection
    {
        // Regla de negocio: el reporte de intervalos usa bloques fijos de 30 minutos.
        $intervalMinutes = self::INTERVAL_MINUTES;
        $handledDisposition = ContactDisposition::Handled->value;
        $abandonedDispositions = ContactDisposition::abandonedIdsSql();
        $rangeStart = $filters->dateFrom.' 00:00:00';
        $rangeEnd = Carbon::parse($filters->dateTo)->addDay()->toDateString().' 00:00:00';

        $query = CallRecord::query()
            ->select([
                'call_queues.name as queue_name',
                DB::raw("to_char(date_trunc('hour', call_records.ivr_started_at) + (EXTRACT(MINUTE FROM call_records.ivr_started_at)::int / {$intervalMinutes}) * interval '{$intervalMinutes} minutes', 'YYYY-MM-DD HH24:MI') as interval_label"),
                DB::raw('COUNT(*) as offered'),
                DB::raw("COUNT(*) FILTER (WHERE call_records.contact_disposition = {$handledDisposition}) as handled"),
                DB::raw("COUNT(*) FILTER (WHERE call_records.contact_disposition IN ({$abandonedDispositions})) as abandoned"),
                DB::raw("AVG(call_records.talk_time + call_records.hold_time + call_records.work_time) FILTER (WHERE call_records.contact_disposition = {$handledDisposition}) as aht"),
                DB::raw("AVG(call_records.queue_time) FILTER (WHERE call_records.contact_disposition = {$handledDisposition}) as asa"),
                DB::raw('MAX(call_records.queue_time) as max_wait_time'),
            ])
            ->join('call_queues', 'call_queues.id', '=', 'call_records.queue_id')
            ->whereRaw('call_records.ivr_started_at >= ?::timestamp', [$rangeStart])
            ->whereRaw('call_records.ivr_started_at < ?::timestamp', [$rangeEnd])
            ->groupBy('call_records.queue_id', 'call_queues.name', 'interval_label')
            ->orderBy('queue_name')
            ->orderBy('interval_label');

        if ($filters->queueId !== null) {
            $query->where('call_records.queue_id', $filters->queueId);
        }

        return $query->get()->map(fn (object $row): VolumeIntervalRowDTO => new VolumeIntervalRowDTO(
            queueName: $row->queue_name,
            interval: $row->interval_label,
            offered: (int) $row->offered,
            handled: (int) $row->handled,
            abandoned: (int) $row->abandoned,
            abandonmentRate: ServiceQualityMetrics::abandonmentRate((int) $row->abandoned, (int) $row->offered),
            aht: $row->aht !== null ? (float) $row->aht : null,
            asa: $row->asa !== null ? (float) $row->asa : null,
            maxWaitTime: $row->max_wait_time !== null ? (int) $row->max_wait_time : null,
        ));
    }

    public function getVolumeSummaryData(ReportFilterDTO $filters): Collection
    {
        $query = QueueDailyMetric::query()
            ->select([
                'call_queues.name as queue_name',
                DB::raw('SUM(queue_daily_metrics.offered_calls) as received'),
                DB::raw('SUM(queue_daily_metrics.handled_calls) as handled'),
                DB::raw('SUM(queue_daily_metrics.abandoned_calls) as abandoned'),
                DB::raw('SUM(queue_daily_metrics.sl_calls) as sl_count'),
                DB::raw('SUM(queue_daily_metrics.total_talk_seconds + queue_daily_metrics.total_hold_seconds + queue_daily_metrics.total_work_seconds) / NULLIF(SUM(queue_daily_metrics.handled_calls), 0) as aht'),
                DB::raw('SUM(queue_daily_metrics.total_wait_seconds) / NULLIF(SUM(queue_daily_metrics.handled_calls), 0) as asa'),
                DB::raw('MAX(queue_daily_metrics.max_wait_seconds) as max_wait_time'),
                DB::raw('MIN(queue_daily_metrics.min_wait_seconds) as min_wait_time'),
                DB::raw('SUM(queue_daily_metrics.total_abandon_seconds) / NULLIF(SUM(queue_daily_metrics.abandoned_calls), 0) as avg_abandon_time'),
            ])
            ->join('call_queues', 'call_queues.id', '=', 'queue_daily_metrics.queue_id')
            ->whereDate('queue_daily_metrics.metric_date', '>=', $filters->dateFrom)
            ->whereDate('queue_daily_metrics.metric_date', '<=', $filters->dateTo)
            ->groupBy('call_queues.id', 'call_queues.name')
            ->orderBy('queue_name');

        if ($filters->queueId !== null) {
            $query->where('queue_daily_metrics.queue_id', $filters->queueId);
        }

        return $query->get()->map(fn (object $row): VolumeRowDTO => new VolumeRowDTO(
            queueName: $row->queue_name,
            date: "{$filters->dateFrom} → {$filters->dateTo}",
            received: (int) $row->received,
            handled: (int) $row->handled,
            abandoned: (int) $row->abandoned,
            abandonmentRate: ServiceQualityMetrics::abandonmentRate((int) $row->abandoned, (int) $row->received),
            aht: $row->aht !== null ? (float) $row->aht : null,
            asa: $row->asa !== null ? (float) $row->asa : null,
            maxWaitTime: $row->max_wait_time !== null ? (int) $row->max_wait_time : null,
            minWaitTime: $row->min_wait_time !== null ? (int) $row->min_wait_time : null,
            avgAbandonTime: $row->avg_abandon_time !== null ? (float) $row->avg_abandon_time : null,
            slaPercentage: ServiceQualityMetrics::serviceLevel((int) $row->sl_count, (int) $row->received),
        ));
    }

    public function getAgentPerformanceData(ReportFilterDTO $filters): Collection
    {
        $filters = $this->resolveScopedFilters($filters);
        $occupancyWeight = $this->occupancyWeightExpression();

        $query = DailyOperatorReport::query()
            ->select([
                'employees.id as employee_id',
                DB::raw("CONCAT(employees.first_name, ' ', employees.last_name) as employee_name"),
                'employees.employee_number',
                'teams.name as team_name',
                DB::raw('COALESCE(SUM(daily_operator_reports.handled_calls), 0) as calls_handled'),
                DB::raw('COALESCE(SUM(daily_operator_reports.total_talk_seconds + daily_operator_reports.total_hold_seconds + daily_operator_reports.total_work_seconds) / NULLIF(SUM(daily_operator_reports.handled_calls), 0), 0) as aht'),
                DB::raw("COALESCE(SUM(COALESCE(daily_operator_reports.occupancy_pct, 0) * {$occupancyWeight}) / NULLIF(SUM(CASE WHEN daily_operator_reports.occupancy_pct IS NOT NULL THEN {$occupancyWeight} ELSE 0 END), 0), 0) as occupancy"),
                DB::raw('COALESCE(SUM(daily_operator_reports.talk_seconds), 0) as talk_time'),
                DB::raw('COALESCE(SUM(daily_operator_reports.ready_seconds), 0) as ready_time'),
                DB::raw('COALESCE(SUM(daily_operator_reports.acw_seconds), 0) as acw_time'),
            ])
            ->join('employees', 'employees.id', '=', 'daily_operator_reports.employee_id')
            ->leftJoin('teams', 'teams.id', '=', 'employees.team_id')
            ->whereDate('daily_operator_reports.report_date', '>=', $filters->dateFrom)
            ->whereDate('daily_operator_reports.report_date', '<=', $filters->dateTo)
            ->groupBy('employees.id', 'employees.first_name', 'employees.last_name', 'employees.employee_number', 'teams.name')
            ->orderByDesc('calls_handled');

        if ($filters->employeeId !== null) {
            $query->where('daily_operator_reports.employee_id', $filters->employeeId);
        }

        $this->applyOrganizationalScope($query, $filters, 'daily_operator_reports.employee_id', 'daily_operator_reports.report_date');

        if ($filters->teamId !== null) {
            $query->where('employees.team_id', $filters->teamId);
        }

        $this->applyOrganizationalScope($query, $filters, 'daily_operator_reports.employee_id', 'daily_operator_reports.report_date');

        return $query->get()->map(fn (object $row): AgentPerformanceRowDTO => new AgentPerformanceRowDTO(
            employeeId: (int) $row->employee_id,
            employeeName: $row->employee_name,
            employeeNumber: $row->employee_number,
            teamName: $row->team_name,
            callsHandled: (int) $row->calls_handled,
            aht: (float) ($row->aht ?? 0),
            occupancy: (float) ($row->occupancy ?? 0),
            talkTime: (float) ($row->talk_time ?? 0),
            readyTime: (float) ($row->ready_time ?? 0),
            acwTime: (float) ($row->acw_time ?? 0),
        ));
    }

    public function getTeamPerformanceData(ReportFilterDTO $filters): Collection
    {
        $filters = $this->resolveScopedFilters($filters);
        $occupancyWeight = $this->occupancyWeightExpression();
        $scheduledSeconds = $this->scheduledSecondsExpression();

        $query = DailyOperatorReport::query()
            ->select([
                'teams.name as team_name',
                DB::raw('COUNT(DISTINCT daily_operator_reports.employee_id) as agent_count'),
                DB::raw('COALESCE(SUM(daily_operator_reports.handled_calls), 0) as total_calls'),
                DB::raw('COALESCE(SUM(daily_operator_reports.total_talk_seconds + daily_operator_reports.total_hold_seconds + daily_operator_reports.total_work_seconds) / NULLIF(SUM(daily_operator_reports.handled_calls), 0), 0) as avg_aht'),
                DB::raw("COALESCE(SUM(COALESCE(daily_operator_reports.occupancy_pct, 0) * {$occupancyWeight}) / NULLIF(SUM(CASE WHEN daily_operator_reports.occupancy_pct IS NOT NULL THEN {$occupancyWeight} ELSE 0 END), 0), 0) as avg_occupancy"),
                DB::raw("COALESCE(SUM(COALESCE(daily_operator_reports.adherence_pct, 0) * {$scheduledSeconds}) / NULLIF(SUM(CASE WHEN daily_operator_reports.adherence_pct IS NOT NULL THEN {$scheduledSeconds} ELSE 0 END), 0), 0) as avg_adherence"),
            ])
            ->join('employees', 'employees.id', '=', 'daily_operator_reports.employee_id')
            ->join('teams', 'teams.id', '=', 'employees.team_id')
            ->whereDate('daily_operator_reports.report_date', '>=', $filters->dateFrom)
            ->whereDate('daily_operator_reports.report_date', '<=', $filters->dateTo)
            ->groupBy('teams.id', 'teams.name')
            ->orderByDesc('total_calls');

        if ($filters->teamId !== null) {
            $query->where('employees.team_id', $filters->teamId);
        }

        $this->applyOrganizationalScope($query, $filters, 'daily_operator_reports.employee_id', 'daily_operator_reports.report_date');

        if ($filters->employeeId !== null) {
            $query->where('daily_operator_reports.employee_id', $filters->employeeId);
        }

        $this->applyOrganizationalScope($query, $filters, 'daily_operator_reports.employee_id', 'daily_operator_reports.report_date');

        return $query->get()->map(fn (object $row): TeamPerformanceRowDTO => new TeamPerformanceRowDTO(
            teamName: $row->team_name,
            agentCount: (int) $row->agent_count,
            totalCalls: (int) $row->total_calls,
            avgAht: (float) ($row->avg_aht ?? 0),
            avgOccupancy: (float) ($row->avg_occupancy ?? 0),
            avgAdherence: (float) ($row->avg_adherence ?? 0),
        ));
    }

    public function getRankingData(ReportFilterDTO $filters): Collection
    {
        $filters = $this->resolveScopedFilters($filters);
        $occupancyWeight = $this->occupancyWeightExpression();
        $scheduledSeconds = $this->scheduledSecondsExpression();

        $query = DailyOperatorReport::query()
            ->select([
                'employees.id as employee_id',
                DB::raw("CONCAT(employees.first_name, ' ', employees.last_name) as employee_name"),
                'employees.employee_number',
                'teams.name as team_name',
                DB::raw('COALESCE(SUM(daily_operator_reports.handled_calls), 0) as calls_handled'),
                DB::raw('COALESCE(SUM(daily_operator_reports.total_talk_seconds + daily_operator_reports.total_hold_seconds + daily_operator_reports.total_work_seconds) / NULLIF(SUM(daily_operator_reports.handled_calls), 0), 0) as aht'),
                DB::raw("COALESCE(SUM(COALESCE(daily_operator_reports.occupancy_pct, 0) * {$occupancyWeight}) / NULLIF(SUM(CASE WHEN daily_operator_reports.occupancy_pct IS NOT NULL THEN {$occupancyWeight} ELSE 0 END), 0), 0) as occupancy"),
                DB::raw("COALESCE(SUM(COALESCE(daily_operator_reports.adherence_pct, 0) * {$scheduledSeconds}) / NULLIF(SUM(CASE WHEN daily_operator_reports.adherence_pct IS NOT NULL THEN {$scheduledSeconds} ELSE 0 END), 0), 0) as adherence"),
            ])
            ->join('employees', 'employees.id', '=', 'daily_operator_reports.employee_id')
            ->leftJoin('teams', 'teams.id', '=', 'employees.team_id')
            ->whereDate('daily_operator_reports.report_date', '>=', $filters->dateFrom)
            ->whereDate('daily_operator_reports.report_date', '<=', $filters->dateTo)
            ->groupBy('employees.id', 'employees.first_name', 'employees.last_name', 'employees.employee_number', 'teams.name')
            ->havingRaw('SUM(daily_operator_reports.handled_calls) > 0');

        if ($filters->teamId !== null) {
            $query->where('employees.team_id', $filters->teamId);
        }

        $this->applyOrganizationalScope($query, $filters, 'daily_operator_reports.employee_id', 'daily_operator_reports.report_date');

        if ($filters->employeeId !== null) {
            $query->where('daily_operator_reports.employee_id', $filters->employeeId);
        }

        $this->applyOrganizationalScope($query, $filters, 'daily_operator_reports.employee_id', 'daily_operator_reports.report_date');

        $rows = $query->get();

        $maxCalls = max(1, (int) $rows->max('calls_handled'));
        $ahtValues = $rows->pluck('aht')->map(fn ($aht): float => (float) $aht);
        $minAht = (float) ($ahtValues->min() ?? 0);
        $maxAht = (float) ($ahtValues->max() ?? 0);
        $ahtRange = $maxAht - $minAht;

        $ranked = $rows->map(function (object $row) use ($maxCalls, $minAht, $ahtRange): object {
            $calls = (int) $row->calls_handled;
            $aht = (float) ($row->aht ?? 0);
            $occupancy = (float) ($row->occupancy ?? 0);

            $callsScore = ($calls / $maxCalls) * 50;
            $ahtScore = $ahtRange > 0
                ? (1 - (($aht - $minAht) / $ahtRange)) * 30
                : 30.0;
            $occupancyScore = (min(100.0, max(0.0, $occupancy)) / 100) * 20;

            $row->score = round($callsScore + $ahtScore + $occupancyScore, 2);

            return $row;
        })->sortByDesc('score')->values();

        $position = 0;

        return $ranked->map(function (object $row) use (&$position): RankingRowDTO {
            $position++;

            return new RankingRowDTO(
                position: $position,
                employeeId: (int) $row->employee_id,
                employeeName: $row->employee_name,
                employeeNumber: $row->employee_number,
                teamName: $row->team_name,
                callsHandled: (int) $row->calls_handled,
                aht: (float) ($row->aht ?? 0),
                occupancy: (float) ($row->occupancy ?? 0),
                adherence: (float) ($row->adherence ?? 0),
                score: (float) $row->score,
            );
        });
    }

    private function baseAbsenceQuery(ReportFilterDTO $filters): Builder
    {
        return ScheduleException::query()
            ->select([
                'employees.id as employee_id',
                DB::raw("CONCAT(employees.first_name, ' ', employees.last_name) as employee_name"),
                'employees.employee_number',
                'teams.name as team_name',
                DB::raw('schedule_exceptions.start_at::date as date'),
                DB::raw("'schedule_exception' as origin_type"),
                'absence_reason_codes.name as cause_name',
                'absence_reason_codes.is_excused as is_justified',
                'schedule_exceptions.is_full_day',
                DB::raw('schedule_exceptions.start_at::time as start_at'),
                DB::raw('schedule_exceptions.end_at::time as end_at'),
                DB::raw('EXTRACT(EPOCH FROM schedule_exceptions.end_at - schedule_exceptions.start_at) / 60 as minutes_absent'),
                'schedule_exceptions.remarks',
            ])
            ->join('employees', 'employees.id', '=', 'schedule_exceptions.employee_id')
            ->leftJoin('teams', 'teams.id', '=', 'employees.team_id')
            ->join('absence_reason_codes', 'absence_reason_codes.id', '=', 'schedule_exceptions.absence_reason_code_id')
            ->whereDate('schedule_exceptions.start_at', '<=', $filters->dateTo)
            ->whereDate('schedule_exceptions.end_at', '>=', $filters->dateFrom);
    }

    private function baseTardinessQuery(ReportFilterDTO $filters): Builder
    {
        return ScheduleException::query()
            ->select([
                'employees.id as employee_id',
                DB::raw("CONCAT(employees.first_name, ' ', employees.last_name) as employee_name"),
                'employees.employee_number',
                'teams.name as team_name',
                DB::raw('schedule_exceptions.start_at::date as date'),
                DB::raw('schedule_exceptions.start_at::time as start_at'),
                DB::raw('NULL::time as actual_start'),
                DB::raw('EXTRACT(EPOCH FROM schedule_exceptions.end_at - schedule_exceptions.start_at) / 60 as minutes_late'),
                DB::raw('absence_reason_codes.name as cause_name'),
                DB::raw("'Tardanza' as incident_type"),
                DB::raw('schedule_exceptions.remarks as justification'),
            ])
            ->join('employees', 'employees.id', '=', 'schedule_exceptions.employee_id')
            ->leftJoin('teams', 'teams.id', '=', 'employees.team_id')
            ->join('absence_reason_codes', 'absence_reason_codes.id', '=', 'schedule_exceptions.absence_reason_code_id')
            ->whereIn('absence_reason_codes.short_code', self::LATENESS_REASON_CODES)
            ->whereDate('schedule_exceptions.start_at', '<=', $filters->dateTo)
            ->whereDate('schedule_exceptions.end_at', '>=', $filters->dateFrom);
    }

    private function applyBaseFilters(Builder $query, ReportFilterDTO $filters): Builder
    {
        if ($filters->teamId !== null) {
            $query->where('employees.team_id', $filters->teamId);
        }

        $this->applyOrganizationalScope($query, $filters, 'daily_operator_reports.employee_id', 'daily_operator_reports.report_date');

        if ($filters->employeeId !== null) {
            $query->where('employees.id', $filters->employeeId);
        }

        return $query;
    }

    /**
     * Días programados por empleado dentro del período, usando asignaciones vigentes.
     *
     * @return array<int, int>
     */
    private function scheduledDaysByEmployee(ReportFilterDTO $filters): array
    {
        $dateExpression = '(ws.week_start_date + (wsa.day_of_week - 1)::int)';

        $query = DB::table('weekly_schedule_assignments as wsa')
            ->join('weekly_schedules as ws', 'ws.id', '=', 'wsa.weekly_schedule_id')
            ->join('employees as e', 'e.id', '=', 'wsa.employee_id')
            ->where('ws.status', 'published')
            ->where('wsa.is_replaced', false)
            ->whereNotNull('wsa.start_time')
            ->whereRaw("{$dateExpression} BETWEEN ?::date AND ?::date", [$filters->dateFrom, $filters->dateTo]);

        if ($filters->teamId !== null) {
            $query->where('e.team_id', $filters->teamId);
        }

        if ($filters->employeeId !== null) {
            $query->where('wsa.employee_id', $filters->employeeId);
        }

        return $query
            ->select('wsa.employee_id')
            ->selectRaw("COUNT(DISTINCT {$dateExpression}) as total_days")
            ->groupBy('wsa.employee_id')
            ->pluck('total_days', 'wsa.employee_id')
            ->map(fn ($value): int => (int) $value)
            ->all();
    }

    /**
     * Días afectados por excepciones de horario, recortados al período consultado.
     *
     * @param  list<string>  $shortCodes
     * @return array<int, int>
     */
    private function exceptionDaysByEmployee(
        ReportFilterDTO $filters,
        array $shortCodes = [],
        bool $excludeLateness = false,
        ?bool $isExcused = null,
    ): array {
        $query = DB::table('schedule_exceptions as se')
            ->join('employees as e', 'e.id', '=', 'se.employee_id')
            ->join('absence_reason_codes as arc', 'arc.id', '=', 'se.absence_reason_code_id')
            ->whereDate('se.start_at', '<=', $filters->dateTo)
            ->whereDate('se.end_at', '>=', $filters->dateFrom);

        if ($shortCodes !== []) {
            $query->whereIn('arc.short_code', $shortCodes);
        }

        if ($excludeLateness) {
            $query->whereNotIn('arc.short_code', self::LATENESS_REASON_CODES);
        }

        if ($isExcused !== null) {
            $query->where('arc.is_excused', $isExcused);
        }

        if ($filters->teamId !== null) {
            $query->where('e.team_id', $filters->teamId);
        }

        if ($filters->employeeId !== null) {
            $query->where('se.employee_id', $filters->employeeId);
        }

        return $query
            ->select('se.employee_id')
            ->selectRaw(
                'SUM(LEAST(se.end_at::date, ?::date) - GREATEST(se.start_at::date, ?::date) + 1) as total_days',
                [$filters->dateTo, $filters->dateFrom],
            )
            ->groupBy('se.employee_id')
            ->pluck('total_days', 'se.employee_id')
            ->map(fn ($value): int => (int) $value)
            ->all();
    }

    /**
     * Ocurrencias de permisos por empleado (una fila del detalle = un permiso).
     *
     * @param  list<string>  $shortCodes
     * @return array<int, int>
     */
    private function exceptionOccurrencesByEmployee(ReportFilterDTO $filters, array $shortCodes): array
    {
        $query = DB::table('schedule_exceptions as se')
            ->join('employees as e', 'e.id', '=', 'se.employee_id')
            ->join('absence_reason_codes as arc', 'arc.id', '=', 'se.absence_reason_code_id')
            ->whereIn('arc.short_code', $shortCodes)
            ->whereDate('se.start_at', '<=', $filters->dateTo)
            ->whereDate('se.end_at', '>=', $filters->dateFrom);

        if ($filters->teamId !== null) {
            $query->where('e.team_id', $filters->teamId);
        }

        if ($filters->employeeId !== null) {
            $query->where('se.employee_id', $filters->employeeId);
        }

        return $query
            ->select('se.employee_id')
            ->selectRaw('COUNT(*) as total_occurrences')
            ->groupBy('se.employee_id')
            ->pluck('total_occurrences', 'se.employee_id')
            ->map(fn ($value): int => (int) $value)
            ->all();
    }

    /**
     * Días con tardanza, sin duplicar la misma fecha entre excepción e incidencia.
     *
     * @return array<int, int>
     */
    private function tardinessDaysByEmployee(ReportFilterDTO $filters): array
    {
        $scheduleExceptions = DB::table('schedule_exceptions as se')
            ->join('employees as e', 'e.id', '=', 'se.employee_id')
            ->join('absence_reason_codes as arc', 'arc.id', '=', 'se.absence_reason_code_id')
            ->whereIn('arc.short_code', self::LATENESS_REASON_CODES)
            ->whereDate('se.start_at', '<=', $filters->dateTo)
            ->whereDate('se.end_at', '>=', $filters->dateFrom)
            ->select('se.employee_id')
            ->selectRaw('se.start_at::date as event_date');

        $incidents = DB::table('attendance_incidents as ai')
            ->join('employees as e', 'e.id', '=', 'ai.employee_id')
            ->join('incident_types as it', 'it.id', '=', 'ai.incident_type_id')
            ->where('it.code', 'LATE')
            ->whereDate('ai.incident_date', '>=', $filters->dateFrom)
            ->whereDate('ai.incident_date', '<=', $filters->dateTo)
            ->select('ai.employee_id')
            ->selectRaw('ai.incident_date as event_date');

        if ($filters->teamId !== null) {
            $scheduleExceptions->where('e.team_id', $filters->teamId);
            $incidents->where('e.team_id', $filters->teamId);
        }

        if ($filters->employeeId !== null) {
            $scheduleExceptions->where('se.employee_id', $filters->employeeId);
            $incidents->where('ai.employee_id', $filters->employeeId);
        }

        $union = $scheduleExceptions->unionAll($incidents);

        return DB::query()
            ->fromSub($union, 'tardiness_days')
            ->select('tardiness_days.employee_id')
            ->selectRaw('COUNT(DISTINCT tardiness_days.event_date) as total_days')
            ->groupBy('tardiness_days.employee_id')
            ->pluck('total_days', 'tardiness_days.employee_id')
            ->map(fn ($value): int => (int) $value)
            ->all();
    }

    /**
     * Denominador de ocupación: tiempo conectado menos tiempo auxiliar.
     */
    private function occupancyWeightExpression(): string
    {
        return '(COALESCE(daily_operator_reports.talk_seconds, 0)
            + COALESCE(daily_operator_reports.ready_seconds, 0)
            + COALESCE(daily_operator_reports.acw_seconds, 0)
            + COALESCE(daily_operator_reports.reserved_seconds, 0))';
    }

    /**
     * Segundos programados de la jornada, soportando turnos que cruzan medianoche.
     */
    private function scheduledSecondsExpression(): string
    {
        return "(CASE
            WHEN daily_operator_reports.scheduled_start IS NULL OR daily_operator_reports.scheduled_end IS NULL THEN 0
            WHEN daily_operator_reports.scheduled_end > daily_operator_reports.scheduled_start
                THEN EXTRACT(EPOCH FROM daily_operator_reports.scheduled_end - daily_operator_reports.scheduled_start)
            WHEN daily_operator_reports.scheduled_end < daily_operator_reports.scheduled_start
                THEN EXTRACT(EPOCH FROM daily_operator_reports.scheduled_end - daily_operator_reports.scheduled_start + interval '24 hours')
            ELSE 0
        END)";
    }

    private function resolveScopedFilters(ReportFilterDTO $filters): ReportFilterDTO
    {
        if (auth()->check() && $filters->accessibleUnitIds === null && $filters->allowedEmployeeIds === null) {
            return app(ReportPolicy::class)->scopeFilters(auth()->user(), $filters);
        }

        return $filters;
    }

    /**
     * Aplica filtro organizacional histórico vigente en la fecha del evento/reporte.
     *
     * @param  array<int, mixed>  $dateBindings
     */
    private function applyOrganizationalScope(mixed $query, ReportFilterDTO $filters, string $employeeColumn, string $dateExpr, array $dateBindings = []): void
    {
        $targetUnitIds = $filters->organizationalUnitId !== null
            ? [$filters->organizationalUnitId]
            : $filters->accessibleUnitIds;

        if ($targetUnitIds === null && $filters->allowedEmployeeIds === null) {
            return;
        }

        $unitIds = array_values(array_unique(array_map('intval', $targetUnitIds ?? [])));
        $allowedEmpIds = $filters->organizationalUnitId === null
            ? array_values(array_unique(array_map('intval', $filters->allowedEmployeeIds ?? [])))
            : [];

        if ($unitIds === [] && $allowedEmpIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(static function ($scopeQuery) use ($unitIds, $allowedEmpIds, $employeeColumn, $dateExpr, $dateBindings): void {
            if ($unitIds !== []) {
                $placeholders = implode(', ', array_fill(0, count($unitIds), '?'));
                $scopeQuery->whereRaw(
                    "EXISTS (SELECT 1 FROM employee_organizational_assignments eoa WHERE eoa.employee_id = {$employeeColumn} AND eoa.valid_from <= ({$dateExpr})::date AND (eoa.valid_until IS NULL OR eoa.valid_until > ({$dateExpr})::date) AND eoa.organizational_unit_id IN ({$placeholders}))",
                    array_merge($dateBindings, $dateBindings, $unitIds)
                );
            }

            if ($allowedEmpIds !== []) {
                $scopeQuery->orWhereIn($employeeColumn, $allowedEmpIds);
            }
        });
    }
}
