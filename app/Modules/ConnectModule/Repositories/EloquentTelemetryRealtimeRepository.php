<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Repositories;

use App\Modules\ConnectModule\Enums\ContactDisposition;
use App\Modules\ConnectModule\Models\AgentRealtimeState;
use App\Modules\ConnectModule\Models\AgentStateTransition;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\ConnectModule\Models\CsqRealtimeStat;
use App\Shared\Contracts\Telemetry\TelemetryRealtimeRepositoryInterface;
use App\Shared\Support\CallQueueCache;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentTelemetryRealtimeRepository implements TelemetryRealtimeRepositoryInterface
{
    public function getRealtimeStates(?array $employeeIds = null): Collection
    {
        $query = AgentRealtimeState::query();

        if ($employeeIds !== null) {
            $query->whereIn('employee_id', $employeeIds);
        }

        return $query->get();
    }

    public function getLatestUpdate(): ?string
    {
        $max = AgentRealtimeState::max('updated_at');

        return $max ? Carbon::parse($max)->toDateTimeString() : null;
    }

    public function getDistinctReasonCodes(): Collection
    {
        return AgentRealtimeState::whereNotNull('reason_code')
            ->distinct()
            ->pluck('reason_code')
            ->sort()
            ->values();
    }

    public function getAgentHistory(int $employeeId, string $date, int $limit = 10): Collection
    {
        return AgentStateTransition::where('employee_id', $employeeId)
            ->whereDate('transition_time', $date)
            ->orderBy('transition_time', 'desc')
            ->limit($limit)
            ->get();
    }

    public function getQueueAhtGoals(): Collection
    {
        return collect(app(CallQueueCache::class)->ahtGoals());
    }

    public function getAllQueues(): Collection
    {
        return app(CallQueueCache::class)->all();
    }

    public function getQueueStats(int $limit = 6): Collection
    {
        $query = CsqRealtimeStat::orderByDesc('calls_waiting');

        if ($limit > 0) {
            $query->take($limit);
        }

        return $query->get()
            ->map(fn ($q): array => [
                'name' => $q->csq_name,
                'waiting' => $q->calls_waiting,
                'handled' => $q->calls_handled_since_midnight ?? 0,
                'abandoned' => $q->calls_abandoned_since_midnight ?? 0,
                'abandon_rate' => ($q->total_calls_since_midnight ?? 0) > 0
                    ? round(($q->calls_abandoned_since_midnight / $q->total_calls_since_midnight) * 100, 1)
                    : 0.0,
                'aht' => '—',
                'sla' => $q->service_level_long_term ? round($q->service_level_long_term, 1).'%' : '—',
                'state' => ($q->service_level_long_term ?? 100) < 80 ? 'critical' : (($q->service_level_long_term ?? 100) < 90 ? 'attention' : 'normal'),
            ]);
    }

    public function getCsqRealtimeStats(): Collection
    {
        return CsqRealtimeStat::orderByDesc('calls_waiting')
            ->get();
    }

    public function getCallTrends(string $from, string $to): Collection
    {
        return DB::table('agent_call_performance')
            ->whereDate('start_time', '>=', $from)
            ->whereDate('start_time', '<=', $to)
            ->select(DB::raw('DATE(start_time) as date'), DB::raw('COUNT(*) as calls'))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->pluck('calls');
    }

    public function getStateDistribution(?array $employeeIds = null): array
    {
        $query = AgentRealtimeState::query();

        if ($employeeIds !== null) {
            $query->whereIn('employee_id', $employeeIds);
        }

        $groups = $query
            ->selectRaw('current_state, COUNT(*) as cnt')
            ->groupBy('current_state')
            ->pluck('cnt', 'current_state');

        return [
            'operating' => (int) ($groups->get('TALKING', 0) + $groups->get('WORK', 0) + $groups->get('RESERVED', 0)),
            'ready' => (int) $groups->get('READY', 0),
            'auxiliar' => (int) $groups->get('NOT_READY', 0),
            'offline' => (int) ($groups->get('LOGOUT', 0) + $groups->get('OFFLINE', 0) + $groups->get('UNKNOWN', 0)),
        ];
    }

    public function getBatchStateTransitions(array $employeeIds, string $date): Collection
    {
        return AgentStateTransition::whereIn('employee_id', $employeeIds)
            ->whereDate('transition_time', $date)
            ->get();
    }

    public function getCallStatsForDate(string $date, ?array $employeeIds = null): object
    {
        $query = CallRecord::whereNotNull('queue_id')
            ->whereDate('ivr_started_at', $date);

        if ($employeeIds !== null) {
            $query->whereIn('employee_id', $employeeIds);
        }

        $row = $query->select(
            DB::raw('COUNT(*) as total'),
            DB::raw('COALESCE(SUM(CASE WHEN contact_disposition = '.ContactDisposition::Handled->value.' THEN 1 ELSE 0 END), 0) as handled')
        )->first();

        return (object) [
            'total' => (int) ($row->total ?? 0),
            'handled' => (int) ($row->handled ?? 0),
        ];
    }

    public function getCallStatsByEmployeeForDate(string $date, array $employeeIds): Collection
    {
        if (empty($employeeIds)) {
            return collect();
        }

        $abandonedIds = ContactDisposition::abandonedIdsSql();
        $handled = ContactDisposition::Handled->value;

        return CallRecord::whereNotNull('queue_id')
            ->whereDate('ivr_started_at', $date)
            ->whereIn('employee_id', $employeeIds)
            ->select(
                'employee_id',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN contact_disposition = {$handled} THEN 1 ELSE 0 END) as handled"),
                DB::raw("SUM(CASE WHEN contact_disposition IN ({$abandonedIds}) THEN 1 ELSE 0 END) as abandoned"),
                DB::raw("SUM(CASE WHEN contact_disposition = {$handled} THEN COALESCE(talk_time, 0) ELSE 0 END) as handled_talk_seconds"),
                DB::raw("SUM(CASE WHEN contact_disposition = {$handled} THEN COALESCE(hold_time, 0) ELSE 0 END) as handled_hold_seconds"),
                DB::raw("SUM(CASE WHEN contact_disposition = {$handled} THEN COALESCE(work_time, 0) ELSE 0 END) as handled_work_seconds"),
            )
            ->groupBy('employee_id')
            ->get()
            ->map(fn ($row): object => (object) [
                'employee_id' => (int) $row->employee_id,
                'total' => (int) $row->total,
                'handled' => (int) $row->handled,
                'abandoned' => (int) $row->abandoned,
                'handled_talk_seconds' => (int) $row->handled_talk_seconds,
                'handled_hold_seconds' => (int) $row->handled_hold_seconds,
                'handled_work_seconds' => (int) $row->handled_work_seconds,
            ]);
    }

    public function getQueuePerformanceByEmployeeForDate(string $date, array $employeeIds): Collection
    {
        if (empty($employeeIds)) {
            return collect();
        }

        $abandonedIds = ContactDisposition::abandonedIdsSql();
        $handled = ContactDisposition::Handled->value;

        return DB::table('call_records')
            ->join('call_queues', 'call_queues.id', '=', 'call_records.queue_id')
            ->whereDate('call_records.ivr_started_at', $date)
            ->whereIn('call_records.employee_id', $employeeIds)
            ->select(
                'call_records.employee_id',
                'call_queues.name as queue_name',
                'call_queues.aht_goal',
                DB::raw('COUNT(call_records.id) as total_offered'),
                DB::raw("SUM(CASE WHEN call_records.contact_disposition = {$handled} THEN 1 ELSE 0 END) as handled"),
                DB::raw("SUM(CASE WHEN call_records.contact_disposition IN ({$abandonedIds}) THEN 1 ELSE 0 END) as abandoned"),
                DB::raw("AVG(CASE WHEN call_records.contact_disposition = {$handled} THEN COALESCE(call_records.talk_time, 0) + COALESCE(call_records.hold_time, 0) + COALESCE(call_records.work_time, 0) END) as avg_aht"),
                DB::raw("AVG(CASE WHEN call_records.contact_disposition = {$handled} THEN call_records.talk_time END) as avg_talk"),
                DB::raw("AVG(CASE WHEN call_records.contact_disposition = {$handled} THEN call_records.work_time END) as avg_work"),
                DB::raw('COALESCE(SUM(call_records.talk_time), 0) as total_talk'),
                DB::raw('COALESCE(SUM(call_records.work_time), 0) as total_work'),
            )
            ->groupBy('call_records.employee_id', 'call_queues.id', 'call_queues.name', 'call_queues.aht_goal')
            ->orderBy('call_records.employee_id')
            ->orderByDesc('handled')
            ->get()
            ->map(fn ($row): object => (object) [
                'employee_id' => (int) $row->employee_id,
                'queue_name' => $row->queue_name,
                'aht_goal' => $row->aht_goal,
                'total_offered' => (int) $row->total_offered,
                'handled' => (int) $row->handled,
                'abandoned' => (int) $row->abandoned,
                'avg_aht' => $row->avg_aht !== null ? (float) $row->avg_aht : null,
                'avg_talk' => $row->avg_talk !== null ? (float) $row->avg_talk : null,
                'avg_work' => $row->avg_work !== null ? (float) $row->avg_work : null,
                'total_talk' => (int) $row->total_talk,
                'total_work' => (int) $row->total_work,
            ]);
    }

    public function getHourlyCallVolumeForDate(string $date, array $employeeIds): Collection
    {
        if (empty($employeeIds)) {
            return collect();
        }

        $abandonedIds = ContactDisposition::abandonedIdsSql();
        $handled = ContactDisposition::Handled->value;

        return CallRecord::whereNotNull('queue_id')
            ->whereDate('ivr_started_at', $date)
            ->whereIn('employee_id', $employeeIds)
            ->selectRaw('EXTRACT(HOUR FROM ivr_started_at) as hour_of_day')
            ->selectRaw('COUNT(*) as offered')
            ->selectRaw("SUM(CASE WHEN contact_disposition = {$handled} THEN 1 ELSE 0 END) as handled")
            ->selectRaw("SUM(CASE WHEN contact_disposition IN ({$abandonedIds}) THEN 1 ELSE 0 END) as abandoned")
            ->groupByRaw('EXTRACT(HOUR FROM ivr_started_at)')
            ->orderBy('hour_of_day')
            ->get()
            ->map(fn ($row): object => (object) [
                'hour_of_day' => (int) $row->hour_of_day,
                'offered' => (int) $row->offered,
                'handled' => (int) $row->handled,
                'abandoned' => (int) $row->abandoned,
            ]);
    }

    public function getAverageServiceLevel(): float
    {
        return (float) (CsqRealtimeStat::avg('service_level_long_term') ?? 0);
    }

    public function getTalkingAgentsByQueue(array $employeeIds): Collection
    {
        return AgentRealtimeState::whereIn('employee_id', $employeeIds)
            ->where('current_state', 'TALKING')
            ->get()
            ->groupBy(fn ($agent) => $agent->metadata['call_info']['queue_name'] ?? 'OTROS')
            ->map->count();
    }

    public function getHistoricalStateDistribution(array $employeeIds, string $date): array
    {
        $states = AgentStateTransition::whereIn('employee_id', $employeeIds)
            ->whereDate('transition_time', $date)
            ->select('agent_state', DB::raw('count(distinct employee_id) as count'))
            ->groupBy('agent_state')
            ->get()
            ->pluck('count', 'agent_state')
            ->toArray();

        return [
            'Ready' => (int) ($states['READY'] ?? 0),
            'Talking' => (int) ($states['TALKING'] ?? 0),
            'AUX' => (int) ($states['NOT_READY'] ?? 0) + (int) ($states['WORK'] ?? 0),
            'Offline' => (int) ($states['LOGOUT'] ?? 0) + (int) ($states['OFFLINE'] ?? 0),
        ];
    }

    public function getCurrentStateDistribution(array $employeeIds): array
    {
        $states = AgentRealtimeState::whereIn('employee_id', $employeeIds)
            ->select('current_state', DB::raw('count(*) as count'))
            ->groupBy('current_state')
            ->get()
            ->pluck('count', 'current_state')
            ->toArray();

        return [
            'Ready' => (int) ($states['READY'] ?? 0),
            'Talking' => (int) ($states['TALKING'] ?? 0),
            'AUX' => (int) ($states['NOT_READY'] ?? 0) + (int) ($states['WORK'] ?? 0),
            'Offline' => (int) ($states['LOGOUT'] ?? 0) + (int) ($states['OFFLINE'] ?? 0),
        ];
    }

    public function getQueuePerformanceReport(string $date, ?array $employeeIds = null): Collection
    {
        $abandonedIds = ContactDisposition::abandonedIdsSql();
        $handled = ContactDisposition::Handled->value;

        $query = CallQueue::leftJoin('call_records', function ($join) use ($date, $employeeIds) {
            $join->on('call_queues.id', '=', 'call_records.queue_id')
                ->whereDate('call_records.ivr_started_at', $date);

            if ($employeeIds !== null) {
                $join->whereIn('call_records.employee_id', $employeeIds);
            }
        })
            ->where('call_queues.is_active', true);

        return $query->select(
            'call_queues.name as queue_name',
            'call_queues.aht_goal',
            DB::raw('COALESCE(COUNT(call_records.id), 0) as total_offered'),
            DB::raw("COALESCE(SUM(CASE WHEN call_records.contact_disposition = {$handled} THEN 1 ELSE 0 END), 0) as handled"),
            DB::raw("COALESCE(SUM(CASE WHEN call_records.contact_disposition IN ({$abandonedIds}) THEN 1 ELSE 0 END), 0) as abandoned"),
            DB::raw("AVG(CASE WHEN call_records.contact_disposition = {$handled} THEN COALESCE(call_records.talk_time, 0) + COALESCE(call_records.hold_time, 0) + COALESCE(call_records.work_time, 0) END) as avg_aht"),
            DB::raw("AVG(CASE WHEN call_records.contact_disposition = {$handled} THEN call_records.talk_time END) as avg_talk"),
            DB::raw("AVG(CASE WHEN call_records.contact_disposition = {$handled} THEN call_records.work_time END) as avg_work"),
            DB::raw('COALESCE(SUM(call_records.talk_time), 0) as total_talk'),
            DB::raw('COALESCE(SUM(call_records.work_time), 0) as total_work'),
            DB::raw('AVG(call_records.queue_time) as avg_asa'),
            DB::raw('MAX(call_records.queue_time) as max_wait'),
            DB::raw("COALESCE(SUM(CASE WHEN call_records.contact_disposition = {$handled} AND call_records.queue_time <= 20 THEN 1 ELSE 0 END), 0) as sl_count"),
        )
            ->groupBy('call_queues.id', 'call_queues.name', 'call_queues.aht_goal')
            ->orderBy('handled', 'desc')
            ->get()
            ->map(fn ($q) => (object) [
                'queue_name' => $q->queue_name,
                'aht_goal' => $q->aht_goal,
                'total_offered' => (int) $q->total_offered,
                'handled' => (int) $q->handled,
                'abandoned' => (int) $q->abandoned,
                'avg_aht' => $q->avg_aht !== null ? (float) $q->avg_aht : null,
                'avg_talk' => $q->avg_talk !== null ? (float) $q->avg_talk : null,
                'avg_work' => $q->avg_work !== null ? (float) $q->avg_work : null,
                'total_talk' => (int) $q->total_talk,
                'total_work' => (int) $q->total_work,
                'avg_asa' => $q->avg_asa !== null ? (float) $q->avg_asa : null,
                'max_wait' => $q->max_wait !== null ? (int) $q->max_wait : null,
                'sl_count' => (int) $q->sl_count,
            ]);
    }

    public function getCallVolumeByDateRange(string $start, string $end): Collection
    {
        $abandonedIds = ContactDisposition::abandonedIdsSql();
        $handled = ContactDisposition::Handled->value;

        return CallRecord::whereNotNull('queue_id')
            ->whereBetween('ivr_started_at', [$start, $end])
            ->select(
                DB::raw('DATE(ivr_started_at) as date'),
                DB::raw("SUM(CASE WHEN contact_disposition = {$handled} THEN 1 ELSE 0 END) as handled"),
                DB::raw("SUM(CASE WHEN contact_disposition IN ({$abandonedIds}) THEN 1 ELSE 0 END) as abandoned"),
            )
            ->groupBy('date')
            ->get()
            ->keyBy('date');
    }
}
