<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Actions;

use App\Modules\ConnectModule\Models\AgentStateTransition;
use Carbon\CarbonInterface;

/**
 * Reconstruye sesiones lógicas de conexión desde polls de estado.
 *
 * Reglas Fase 1 (03-agent-sessions-analysis.md):
 * - agent_login_id NO es una sesión; la sesión es una racha de polls.
 * - duration siempre es 0 en realtime: la permanencia se deriva de deltas
 *   (siguiente transition_time - actual). Nunca se interpreta duration.
 * - Una racha se cierra por evento LOGOUT o por gap mayor al umbral.
 * - Sin LOGOUT de cierre la sesión queda marcada como incompleta.
 *
 * @return array<int, array{agent_login_id: string, employee_id: int, started_at: string, ended_at: string, duration_seconds: int, status: string, polls: int, states: array<string, int>}>
 */
final class ReconstructAgentSessionsAction
{
    public function execute(int $employeeId, CarbonInterface $from, CarbonInterface $to, int $gapThresholdSeconds = 900): array
    {
        $transitions = AgentStateTransition::where('employee_id', $employeeId)
            ->where('transition_time', '>=', $from)
            ->where('transition_time', '<=', $to)
            ->orderBy('transition_time')
            ->orderBy('id')
            ->get();

        if ($transitions->isEmpty()) {
            return [];
        }

        $sessions = [];
        $current = null;

        foreach ($transitions as $index => $transition) {
            $next = $transitions->get($index + 1);
            $sliceEnd = $next && $next->transition_time->greaterThan($transition->transition_time)
                ? min($next->transition_time, $to)
                : min($transition->transition_time->copy()->addSeconds($gapThresholdSeconds), $to);

            $seconds = (int) max(0, $transition->transition_time->diffInSeconds($sliceEnd));

            if ($current === null) {
                $current = $this->openSession($transition);
            }

            $state = strtoupper(trim($transition->agent_state));

            if ($state === 'LOGOUT') {
                // LOGOUT es un evento, no una permanencia (Fase 1): duración 0.
                $seconds = 0;
                $sliceEnd = $transition->transition_time;
            }
            $current['states'][$state] = ($current['states'][$state] ?? 0) + $seconds;
            $current['polls']++;
            $current['ended_at'] = $sliceEnd->toDateTimeString();
            $current['duration_seconds'] += $seconds;

            $gap = $next ? $transition->transition_time->diffInSeconds($next->transition_time) : 0;
            $closes = $state === 'LOGOUT' || ($next !== null && $gap > $gapThresholdSeconds) || $next === null;

            if ($closes) {
                $current['status'] = $state === 'LOGOUT' ? 'complete' : 'incomplete';
                $sessions[] = $current;
                $current = null;
            }
        }

        return array_values($sessions);
    }

    /**
     * @return array{agent_login_id: string, employee_id: int, started_at: string, ended_at: string, duration_seconds: int, status: string, polls: int, states: array<string, int>}
     */
    private function openSession(AgentStateTransition $transition): array
    {
        return [
            'agent_login_id' => $transition->agent_login_id,
            'employee_id' => (int) $transition->employee_id,
            'started_at' => $transition->transition_time->toDateTimeString(),
            'ended_at' => $transition->transition_time->toDateTimeString(),
            'duration_seconds' => 0,
            'status' => 'incomplete',
            'polls' => 0,
            'states' => [],
        ];
    }
}
