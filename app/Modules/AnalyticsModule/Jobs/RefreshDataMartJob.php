<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Jobs;

use App\Modules\AnalyticsModule\Models\AnalyticsProcessingRun;
use App\Modules\ConnectModule\Models\AgentCallPerformance;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\OperationsModule\Models\AgentIntervalMetric;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\Skill;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class RefreshDataMartJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public int $backoff = 60;

    /** @var array<string, array{team_id: ?int, organizational_unit_id: ?int}> */
    private array $historicalContextCache = [];

    public function __construct(
        private readonly ?CarbonInterface $startDate = null,
        private readonly ?CarbonInterface $endDate = null,
    ) {
        $this->onQueue('wfm-heavy');
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('refresh_datamart'))->expireAfter(600)];
    }

    public function handle(): void
    {
        $start = $this->startDate ?? CarbonImmutable::yesterday()->startOfDay();
        $end = $this->endDate ?? CarbonImmutable::now()->endOfDay();
        $this->historicalContextCache = [];

        Log::info("Refreshing DataMart from {$start->toDateString()} to {$end->toDateString()}");

        // Propietario del run principal (Fase 4, addendum A2).
        // Si otro worker ya corre el mismo proceso y período, el índice
        // parcial 'running' rechaza la fila y el job reintenta.
        $run = AnalyticsProcessingRun::start('datamart', $start, $end, 'scheduler', [
            'start' => $start->toDateTimeString(),
            'end' => $end->toDateTimeString(),
        ]);

        try {
            DB::transaction(function () use ($start, $end): void {
                if (DB::getDriverName() === 'pgsql') {
                    DB::statement("SELECT pg_advisory_xact_lock(hashtext('analytics:refresh_datamart'))");
                }

                $this->refreshDimensions();
                $this->refreshFactCalls($start, $end);
                $this->refreshFactSchedule($start, $end);
                $this->refreshFactQuality($start, $end);
                $this->refreshFactAbsence($start, $end);
                $this->refreshFactAgentInterval($start, $end);
            });

            $run->finish();
        } catch (\Throwable $e) {
            $run->fail(substr($e->getMessage(), 0, 2000));

            throw $e;
        }

        Log::info('DataMart refresh completed');
    }

    private function refreshDimensions(): void
    {
        $unitRows = [];
        $unitNames = [];
        $walkTree = static function (array $nodes) use (&$walkTree, &$unitRows, &$unitNames): void {
            foreach ($nodes as $node) {
                $unit = $node->unit;
                $unitNames[$unit->id] = $unit->name;
                $unitRows[] = [
                    'organizational_unit_id' => $unit->id,
                    'code' => $unit->code,
                    'name' => $unit->name,
                    'unit_type' => $unit->type,
                    'parent_id' => $unit->parentId,
                    'is_active' => $unit->isActive,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if ($node->children !== []) {
                    $walkTree($node->children);
                }
            }
        };
        $walkTree(app(OrganizationalStructureQueryInterface::class)->getTree(false)->roots);

        if ($unitRows !== []) {
            DB::table('dim_organizational_unit')->upsert(
                $unitRows,
                ['organizational_unit_id'],
                ['code', 'name', 'unit_type', 'parent_id', 'is_active', 'updated_at']
            );
        }

        Employee::with(['team', 'department', 'position', 'currentSupervisor.supervisor', 'currentOrganizationalAssignment'])
            ->chunk(100, function ($employees) use ($unitNames): void {
                $batch = [];
                foreach ($employees as $e) {
                    $unitId = $e->currentOrganizationalAssignment?->organizational_unit_id;
                    $supervisor = $e->currentSupervisor?->supervisor;
                    $batch[] = [
                        'employee_id' => $e->id,
                        'employee_number' => $e->employee_number,
                        'full_name' => $e->full_name,
                        'email' => $e->email,
                        'team_id' => $e->team_id,
                        'team_name' => $e->team?->name,
                        'department_id' => $e->department_id,
                        'department_name' => $e->department?->name,
                        'organizational_unit_id' => $unitId,
                        'organizational_unit_name' => $unitId !== null ? ($unitNames[$unitId] ?? null) : null,
                        'position_id' => $e->position_id,
                        'position_name' => $e->position?->name,
                        'supervisor_id' => $e->currentSupervisor?->supervisor_employee_id,
                        'supervisor_name' => $supervisor?->full_name,
                        'hire_date' => $e->hire_date,
                        'is_active' => $e->is_active,
                        'is_manager' => $e->is_manager,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                if ($batch !== []) {
                    DB::table('dim_employee')->upsert(
                        $batch,
                        ['employee_id'],
                        ['employee_number', 'full_name', 'email', 'team_id', 'team_name', 'department_id', 'department_name', 'organizational_unit_id', 'organizational_unit_name', 'position_id', 'position_name', 'supervisor_id', 'supervisor_name', 'hire_date', 'is_active', 'is_manager', 'updated_at']
                    );
                }
            });

        Team::with('supervisor')->chunk(100, function ($teams): void {
            $batch = [];
            foreach ($teams as $t) {
                $batch[] = [
                    'team_id' => $t->id,
                    'name' => $t->name,
                    'supervisor_id' => $t->supervisor_id,
                    'supervisor_name' => $t->supervisor?->name,
                    'is_active' => $t->is_active ?? true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if ($batch !== []) {
                DB::table('dim_team')->upsert($batch, ['team_id'], ['name', 'supervisor_id', 'supervisor_name', 'is_active', 'updated_at']);
            }
        });

        Department::with('directorate')->chunk(100, function ($departments): void {
            $batch = [];
            foreach ($departments as $d) {
                $batch[] = [
                    'department_id' => $d->id,
                    'name' => $d->name,
                    'directorate_id' => $d->directorate_id,
                    'directorate_name' => $d->directorate?->name,
                    'is_active' => $d->is_active ?? true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if ($batch !== []) {
                DB::table('dim_department')->upsert($batch, ['department_id'], ['name', 'directorate_id', 'directorate_name', 'is_active', 'updated_at']);
            }
        });

        CallQueue::with('channel')->chunk(100, function ($queues): void {
            $batch = [];
            foreach ($queues as $q) {
                $batch[] = [
                    'queue_id' => $q->id,
                    'name' => $q->name,
                    'channel_name' => $q->channel?->name,
                    'aht_goal' => $q->aht_goal ?? 300,
                    'is_active' => $q->is_active ?? true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if ($batch !== []) {
                DB::table('dim_queue')->upsert($batch, ['queue_id'], ['name', 'channel_name', 'aht_goal', 'is_active', 'updated_at']);
            }
        });

        Schedule::chunk(100, function ($shifts): void {
            $batch = [];
            foreach ($shifts as $s) {
                $batch[] = [
                    'shift_id' => $s->id,
                    'name' => $s->name,
                    'start_time' => $s->start_time,
                    'end_time' => $s->end_time,
                    'total_minutes' => $s->total_minutes ?? 480,
                    'is_active' => $s->is_active ?? true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if ($batch !== []) {
                DB::table('dim_shift')->upsert($batch, ['shift_id'], ['name', 'start_time', 'end_time', 'total_minutes', 'is_active', 'updated_at']);
            }
        });

        Skill::chunk(100, function ($skills): void {
            $batch = [];
            foreach ($skills as $sk) {
                $batch[] = [
                    'skill_id' => $sk->id,
                    'name' => $sk->name,
                    'code' => $sk->code,
                    'category' => $sk->category,
                    'is_active' => $sk->is_active ?? true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if ($batch !== []) {
                DB::table('dim_skill')->upsert($batch, ['skill_id'], ['name', 'code', 'category', 'is_active', 'updated_at']);
            }
        });
    }

    private function refreshFactCalls(CarbonInterface $start, CarbonInterface $end): void
    {
        $records = AgentCallPerformance::whereBetween('start_time', [$start, $end])
            ->with(['employee'])
            ->get();

        if ($records->isEmpty()) {
            return;
        }

        $intervalMinutes = 15;
        $batch = [];

        foreach ($records as $r) {
            $ts = $r->start_time;
            if (! $ts) {
                continue;
            }

            $handleSeconds = ($r->talk_time ?? 0) + ($r->hold_time ?? 0) + ($r->work_time ?? 0);
            $dateStr = $ts->toDateString();
            $minutesSinceMidnight = (int) $ts->format('H') * 60 + (int) $ts->format('i');
            $slot = (int) floor($minutesSinceMidnight / $intervalMinutes);
            $intervalId = $slot + 1;

            $employee = $r->employee;
            $ctx = $r->employee_id ? $this->resolveHistoricalContext((int) $r->employee_id, $dateStr, $employee) : ['team_id' => null, 'organizational_unit_id' => null];

            $batch[] = [
                'dim_date_id' => (int) str_replace('-', '', $dateStr),
                'dim_interval_id' => $intervalId,
                'dim_employee_id' => $r->employee_id,
                'dim_queue_id' => null,
                'dim_team_id' => $ctx['team_id'],
                'dim_department_id' => $employee?->department_id,
                'organizational_unit_id' => $ctx['organizational_unit_id'],
                'source_call_id' => $r->id,
                'talk_seconds' => $r->talk_time ?? 0,
                'hold_seconds' => $r->hold_time ?? 0,
                'wrap_seconds' => $r->work_time ?? 0,
                'ring_seconds' => 0,
                'queue_seconds' => 0,
                'handle_seconds' => $handleSeconds,
                'is_abandoned' => false,
                'is_handled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $this->upsertFact(
            'fact_calls',
            $batch,
            ['source_call_id'],
            ['dim_team_id', 'organizational_unit_id', 'talk_seconds', 'hold_seconds', 'wrap_seconds', 'handle_seconds']
        );
    }

    private function refreshFactSchedule(CarbonInterface $start, CarbonInterface $end): void
    {
        $intervalMinutes = 15;
        $intervalsPerDay = (24 * 60) / $intervalMinutes;

        $current = $start->copy()->startOfDay();
        $endDay = $end->copy()->endOfDay();

        while ($current->lte($endDay)) {
            $dateStr = $current->toDateString();
            $dayOfWeek = (int) $current->format('N');
            $weekStart = $current->copy()->startOfWeek(CarbonInterface::MONDAY);

            $weeklySchedule = WeeklySchedule::where('week_start_date', $weekStart->toDateString())
                ->where('status', 'published')
                ->first();

            if (! $weeklySchedule) {
                $current = $current->addDay();

                continue;
            }

            $assignments = WeeklyScheduleAssignment::with(['employee', 'schedule'])
                ->where('weekly_schedule_id', $weeklySchedule->id)
                ->where('day_of_week', $dayOfWeek)
                ->where('is_replaced', false)
                ->get();

            $batch = [];
            foreach ($assignments as $a) {
                $employee = $a->employee;
                if (! $employee) {
                    continue;
                }

                $ctx = $this->resolveHistoricalContext((int) $a->employee_id, $dateStr, $employee);

                for ($slot = 0; $slot < $intervalsPerDay; $slot++) {
                    $intervalStartTime = sprintf('%02d:%02d:00', intdiv($slot * $intervalMinutes, 60), ($slot * $intervalMinutes) % 60);
                    $intervalEndTime = sprintf('%02d:%02d:00', intdiv(($slot + 1) * $intervalMinutes, 60), (($slot + 1) * $intervalMinutes) % 60);
                    $scheduledStart = $a->start_time?->format('H:i:s');
                    $scheduledEnd = $a->end_time?->format('H:i:s');

                    $isScheduled = $scheduledStart && $scheduledEnd
                        && $scheduledStart < $intervalEndTime
                        && $scheduledEnd > $intervalStartTime;
                    $intervalId = $slot + 1;

                    $batch[] = [
                        'dim_date_id' => (int) str_replace('-', '', $dateStr),
                        'dim_interval_id' => $intervalId,
                        'dim_employee_id' => $a->employee_id,
                        'dim_team_id' => $ctx['team_id'],
                        'dim_department_id' => $employee->department_id,
                        'organizational_unit_id' => $ctx['organizational_unit_id'],
                        'dim_shift_id' => $a->schedule_id,
                        'scheduled_start' => $scheduledStart,
                        'scheduled_end' => $scheduledEnd,
                        'scheduled_minutes' => $isScheduled ? $intervalMinutes : 0,
                        'lunch_minutes' => 0,
                        'break_minutes' => 0,
                        'is_off' => ! $isScheduled,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            $this->upsertFact(
                'fact_schedule',
                $batch,
                ['dim_date_id', 'dim_interval_id', 'dim_employee_id'],
                ['dim_team_id', 'organizational_unit_id', 'scheduled_minutes', 'is_off']
            );
            $current = $current->addDay();
        }
    }

    private function refreshFactQuality(CarbonInterface $start, CarbonInterface $end): void
    {
        Evaluation::query()
            ->operational()
            ->whereBetween('dteval', [$start->toDateString(), $end->toDateString()])
            ->with(['employee', 'queue', 'interaction'])
            ->chunk(100, function ($evaluations): void {
                $batch = [];
                foreach ($evaluations as $ev) {
                    $dateStr = $ev->dteval?->toDateString() ?? $ev->created_at?->toDateString() ?? now()->toDateString();
                    $ctx = $this->resolveHistoricalContext((int) $ev->employee_id, $dateStr, $ev->employee);

                    $batch[] = [
                        'dim_date_id' => (int) str_replace('-', '', $dateStr),
                        'dim_employee_id' => $ev->employee_id,
                        'dim_queue_id' => $ev->queue_id,
                        'dim_team_id' => $ctx['team_id'],
                        'organizational_unit_id' => $ctx['organizational_unit_id'],
                        'source_evaluation_id' => $ev->id,
                        'interaction_id' => $ev->interaction_id,
                        'source_type' => $ev->interaction?->source_type?->value,
                        'metadata_source' => $ev->interaction?->metadata_source,
                        'score' => $ev->score_final ?? $ev->score,
                        'max_score' => $ev->max_score_applicable ?? 100,
                        'score_pct' => ($ev->score_final ?? $ev->score) !== null
                            ? round((float) ($ev->score_final ?? $ev->score), 2) : null,
                        'has_redflag' => $ev->has_redflag ?? false,
                        'evaluator_id' => $ev->evaluator_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                $this->upsertFact(
                    'fact_quality',
                    $batch,
                    ['source_evaluation_id'],
                    ['dim_team_id', 'organizational_unit_id', 'score', 'score_pct', 'interaction_id', 'source_type', 'metadata_source']
                );
            });
    }

    /**
     * Sincronización controlada de ausencias (Fase 4, addendum A4).
     *
     * Upsert idempotente por (fecha, empleado, source_*) + borrado controlado
     * de obsoletos, todo dentro de la transacción del run: un fallo intermedio
     * revierte sin pérdida y un reproceso no duplica.
     */
    private function refreshFactAbsence(CarbonInterface $start, CarbonInterface $end): void
    {
        $startDim = (int) str_replace('-', '', $start->toDateString());
        $endDim = (int) str_replace('-', '', $end->toDateString());

        $before = (int) DB::table('fact_absence')
            ->whereBetween('dim_date_id', [$startDim, $endDim])
            ->count();

        $exceptions = ScheduleException::with(['employee', 'reason'])
            ->whereDate('start_at', '<=', $end->toDateString())
            ->whereDate('end_at', '>=', $start->toDateString())
            ->get();

        $batch = [];
        foreach ($exceptions as $ex) {
            $exStart = $ex->start_at->max($start);
            $exEnd = $ex->end_at->min($end);
            $minutes = (int) ceil($exStart->diffInMinutes($exEnd));
            $dateStr = $ex->start_at?->toDateString() ?? $start->toDateString();

            $employee = $ex->employee;
            $ctx = $this->resolveHistoricalContext((int) $ex->employee_id, $dateStr, $employee);

            $batch[] = [
                'dim_date_id' => (int) str_replace('-', '', $dateStr),
                'dim_employee_id' => $ex->employee_id,
                'dim_team_id' => $ctx['team_id'],
                'dim_department_id' => $employee?->department_id,
                'organizational_unit_id' => $ctx['organizational_unit_id'],
                'source_exception_id' => $ex->id,
                'source_leave_id' => null,
                'reason_name' => $ex->reason?->name ?? 'Unknown',
                'duration_minutes' => $minutes,
                'is_full_day' => $ex->is_full_day ?? false,
                'is_excused' => $ex->reason?->is_excused ?? true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $leaves = LeaveRequest::with(['employee'])
            ->whereIn('status', ['approved', 'aprobado'])
            ->whereDate('start_time', '<=', $end->toDateString())
            ->whereDate('end_time', '>=', $start->toDateString())
            ->get();

        foreach ($leaves as $lv) {
            $lvStart = $lv->start_time->max($start);
            $lvEnd = $lv->end_time->min($end);
            $minutes = (int) ceil($lvStart->diffInMinutes($lvEnd));
            $dateStr = $lv->start_time?->toDateString() ?? $start->toDateString();

            $employee = $lv->employee;
            $ctx = $this->resolveHistoricalContext((int) $lv->employee_id, $dateStr, $employee);

            $batch[] = [
                'dim_date_id' => (int) str_replace('-', '', $dateStr),
                'dim_employee_id' => $lv->employee_id,
                'dim_team_id' => $ctx['team_id'],
                'dim_department_id' => $employee?->department_id,
                'organizational_unit_id' => $ctx['organizational_unit_id'],
                'source_exception_id' => null,
                'source_leave_id' => $lv->id,
                'reason_name' => $lv->type,
                'duration_minutes' => $minutes,
                'is_full_day' => false,
                'is_excused' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($batch !== []) {
            $this->upsertFact(
                'fact_absence',
                $batch,
                ['dim_date_id', 'dim_employee_id', 'source_exception_id', 'source_leave_id'],
                ['dim_team_id', 'dim_department_id', 'organizational_unit_id', 'reason_name', 'duration_minutes', 'is_full_day', 'is_excused']
            );
        }

        $this->deleteObsoleteAbsences($startDim, $endDim, $batch);

        $after = (int) DB::table('fact_absence')
            ->whereBetween('dim_date_id', [$startDim, $endDim])
            ->count();

        if ($batch !== [] && $after === 0) {
            throw new \RuntimeException('fact_absence quedó vacía tras sincronizar un período con fuentes.');
        }

        if ($after < $before) {
            Log::warning("fact_absence: {$before} → {$after} registros en rango [{$startDim}, {$endDim}] (obsoletos depurados).");
        }
    }

    /**
     * Elimina solo los hechos del rango cuyas fuentes ya no existen.
     * Listas vacías + batch vacío = fuentes sin registros: depura el rango.
     */
    private function deleteObsoleteAbsences(int $startDim, int $endDim, array $batch): void
    {
        $exceptionIds = collect($batch)->pluck('source_exception_id')->filter()->unique()->values()->all();
        $leaveIds = collect($batch)->pluck('source_leave_id')->filter()->unique()->values()->all();

        DB::table('fact_absence')
            ->whereBetween('dim_date_id', [$startDim, $endDim])
            ->where(function ($q) use ($exceptionIds, $leaveIds): void {
                $q->where(function ($q) use ($exceptionIds): void {
                    $exceptionIds === []
                        ? $q->whereNotNull('source_exception_id')
                        : $q->whereNotNull('source_exception_id')->whereNotIn('source_exception_id', $exceptionIds);
                })->orWhere(function ($q) use ($leaveIds): void {
                    $leaveIds === []
                        ? $q->whereNotNull('source_leave_id')
                        : $q->whereNotNull('source_leave_id')->whereNotIn('source_leave_id', $leaveIds);
                });
            })
            ->delete();
    }

    private function refreshFactAgentInterval(CarbonInterface $start, CarbonInterface $end): void
    {
        $intervalMinutes = 15;

        AgentIntervalMetric::with(['employee'])
            ->whereBetween('interval_start', [$start, $end])
            ->chunk(100, function ($metrics) use ($intervalMinutes): void {
                $batch = [];
                foreach ($metrics as $m) {
                    $ts = $m->interval_start;
                    if (! $ts) {
                        continue;
                    }
                    $dateStr = $ts->toDateString();
                    $minutesSinceMidnight = (int) $ts->format('H') * 60 + (int) $ts->format('i');
                    $slot = (int) floor($minutesSinceMidnight / $intervalMinutes);
                    $intervalId = $slot + 1;

                    $employee = $m->employee;
                    $ctx = $this->resolveHistoricalContext((int) $m->employee_id, $dateStr, $employee);

                    $batch[] = [
                        'dim_date_id' => (int) str_replace('-', '', $dateStr),
                        'dim_interval_id' => $intervalId,
                        'dim_employee_id' => $m->employee_id,
                        'dim_team_id' => $ctx['team_id'],
                        'dim_department_id' => $employee?->department_id,
                        'organizational_unit_id' => $ctx['organizational_unit_id'],
                        'talk_seconds' => $m->talk_seconds,
                        'hold_seconds' => $m->hold_seconds,
                        'ready_seconds' => $m->ready_seconds,
                        'not_ready_seconds' => $m->not_ready_seconds,
                        'wrap_seconds' => $m->wrap_seconds,
                        'calls_handled' => $m->calls_handled,
                        'aht_seconds' => $m->aht_seconds,
                        'occupancy' => $m->occupancy,
                        'utilization' => $m->utilization,
                        'adherence' => $m->adherence,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                $this->upsertFact(
                    'fact_agent_interval',
                    $batch,
                    ['dim_date_id', 'dim_interval_id', 'dim_employee_id'],
                    ['dim_team_id', 'organizational_unit_id', 'talk_seconds', 'hold_seconds', 'calls_handled', 'occupancy']
                );
            });
    }

    /**
     * Resuelve adscripción organizacional y equipo operativo vigentes en la fecha histórica del hecho.
     *
     * @return array{team_id: ?int, organizational_unit_id: ?int}
     */
    private function resolveHistoricalContext(int $employeeId, string $dateStr, ?Employee $employee): array
    {
        $cacheKey = "{$employeeId}:{$dateStr}";
        if (isset($this->historicalContextCache[$cacheKey])) {
            return $this->historicalContextCache[$cacheKey];
        }

        $unitId = EmployeeOrganizationalAssignment::query()
            ->where('employee_id', $employeeId)
            ->activeAt($dateStr)
            ->value('organizational_unit_id');

        $teamId = TeamMember::query()
            ->where('employee_id', $employeeId)
            ->whereDate('joined_at', '<=', $dateStr)
            ->where(static function ($q) use ($dateStr): void {
                $q->whereNull('left_at')
                    ->orWhereDate('left_at', '>', $dateStr);
            })
            ->orderByDesc('joined_at')
            ->orderByDesc('id')
            ->value('team_id');

        return $this->historicalContextCache[$cacheKey] = [
            'team_id' => $teamId !== null ? (int) $teamId : ($employee?->team_id !== null ? (int) $employee->team_id : null),
            'organizational_unit_id' => $unitId !== null ? (int) $unitId : null,
        ];
    }

    private function upsertFact(string $table, array $rows, array $uniqueBy, array $updateFields): void
    {
        if (empty($rows)) {
            return;
        }

        foreach ($rows as &$row) {
            $row['updated_at'] = now();
        }

        try {
            DB::table($table)->upsert($rows, $uniqueBy, $updateFields);
        } catch (QueryException $e) {
            if ($e->getCode() === '42P10' || str_contains($e->getMessage(), 'ON CONFLICT')) {
                Log::warning("upsertFact fallback insert para {$table} (sin unique {$e->getMessage()})");
                $this->fallbackInsert($table, $rows, $uniqueBy);
            } else {
                throw $e;
            }
        }
    }

    private function fallbackInsert(string $table, array $rows, array $uniqueBy): void
    {
        $sourceField = collect($uniqueBy)->first(fn (string $c) => str_starts_with($c, 'source_'));

        if ($sourceField !== null) {
            $ids = collect($rows)->pluck($sourceField)->filter()->unique()->values()->all();
            if ($ids !== []) {
                DB::table($table)->whereIn($sourceField, $ids)->delete();
            }
            DB::table($table)->insert($rows);

            return;
        }

        DB::table($table)->insertOrIgnore($rows);
    }
}
