<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Actions;

use App\Modules\ConnectModule\Models\AgentCallPerformance;
use App\Modules\ConnectModule\Models\AgentStateTransition;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Controles de calidad §5.7.2. Solo lectura: cuenta y muestrea sin
 * modificar ni corregir registros.
 *
 * @return array<int, array{control: string, issues: int, samples: array<int|string>}>
 */
final class DetectDataQualityAction
{
    private const KNOWN_STATES = ['READY', 'NOT_READY', 'TALKING', 'HOLD', 'WORK', 'LOGOUT', 'RESERVED', 'AUX'];

    private const KNOWN_CALL_TYPES = ['Answered', 'Abandoned', 'Missed'];

    public function execute(CarbonInterface $from, CarbonInterface $to, int $sampleLimit = 5): array
    {
        return [
            $this->check('duplicated_transitions', AgentStateTransition::query()
                ->select('agent_login_id', 'transition_time', 'agent_state', DB::raw('COUNT(*) as c'))
                ->whereBetween('transition_time', [$from, $to])
                ->groupBy('agent_login_id', 'transition_time', 'agent_state')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('c'), $sampleLimit),
            $this->check('unknown_employee', AgentStateTransition::query()
                ->whereBetween('transition_time', [$from, $to])
                ->whereNotNull('employee_id')
                ->whereNotIn('employee_id', fn ($q) => $q->select('id')->from('employees'))
                ->pluck('id'), $sampleLimit),
            $this->check('unknown_state', AgentStateTransition::query()
                ->whereBetween('transition_time', [$from, $to])
                ->whereNotIn('agent_state', self::KNOWN_STATES)
                ->pluck('id'), $sampleLimit),
            $this->check('unknown_call_type', AgentCallPerformance::query()
                ->whereBetween('start_time', [$from, $to])
                ->whereNotNull('call_type')
                ->whereNotIn('call_type', self::KNOWN_CALL_TYPES)
                ->pluck('id'), $sampleLimit),
            $this->check('invalid_call_dates', AgentCallPerformance::query()
                ->whereBetween('start_time', [$from, $to])
                ->whereColumn('end_time', '<', 'start_time')
                ->pluck('id'), $sampleLimit),
            $this->check('incomplete_calls', AgentCallPerformance::query()
                ->whereBetween('start_time', [$from, $to])
                ->where(fn ($q) => $q->whereNull('start_time')->orWhereNull('end_time'))
                ->pluck('id'), $sampleLimit),
            $this->check('unidentified_queue', AgentCallPerformance::query()
                ->whereBetween('start_time', [$from, $to])
                ->where(fn ($q) => $q->whereNull('csq_name')->orWhere('csq_name', ''))
                ->pluck('id'), $sampleLimit),
            $this->check('inconsistent_durations', AgentCallPerformance::query()
                ->whereBetween('start_time', [$from, $to])
                ->whereRaw('ABS(total_duration - (talk_time + hold_time + work_time)) > 60')
                ->pluck('id'), $sampleLimit),
            $this->incompleteSessions($from, $to, $sampleLimit),
        ];
    }

    /**
     * @param  Collection<int, int|string>  $ids
     * @return array{control: string, issues: int, samples: array<int|string>}
     */
    private function check(string $control, $ids, int $sampleLimit): array
    {
        return [
            'control' => $control,
            'issues' => $ids->count(),
            'samples' => $ids->take($sampleLimit)->values()->all(),
        ];
    }

    /**
     * @return array{control: string, issues: int, samples: array<int|string>}
     */
    private function incompleteSessions(CarbonInterface $from, CarbonInterface $to, int $sampleLimit): array
    {
        $lastStates = AgentStateTransition::query()
            ->select('agent_login_id', DB::raw('MAX(transition_time) as last_time'))
            ->whereBetween('transition_time', [$from, $to])
            ->groupBy('agent_login_id')
            ->get();

        $incomplete = [];
        foreach ($lastStates as $row) {
            $last = AgentStateTransition::where('agent_login_id', $row->agent_login_id)
                ->where('transition_time', $row->last_time)
                ->orderByDesc('id')
                ->value('agent_state');

            if ($last !== null && strtoupper(trim($last)) !== 'LOGOUT') {
                $incomplete[] = $row->agent_login_id;
            }
        }

        return [
            'control' => 'incomplete_sessions',
            'issues' => count($incomplete),
            'samples' => array_slice($incomplete, 0, $sampleLimit),
        ];
    }
}
