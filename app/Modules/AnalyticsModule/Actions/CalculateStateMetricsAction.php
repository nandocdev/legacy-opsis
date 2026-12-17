<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Actions;

use Carbon\CarbonInterface;

/**
 * Métricas temporales por empleado desde sesiones reconstruidas.
 *
 * Procedencia (addendum A3): T/H/W provienen de ESTADOS (polls Finesse),
 * no de llamadas (fuente vacía). Sin ceros artificiales: denominador 0
 * o componentes ausentes ⇒ null + flag de calidad, nunca 0.
 * - Occupancy: (T+H+W) / Ready — eficiencia sobre tiempo disponible.
 * - CallOccupancy: (T+H) / Ready — telefónica, excluye trabajo posterior.
 * - Utilization: (T+H+W) / Login — productiva sobre conexión.
 */
final class CalculateStateMetricsAction
{
    public function __construct(
        private readonly ReconstructAgentSessionsAction $reconstruct,
    ) {}

    /**
     * @return array{login_seconds: int, ready_seconds: int, talking_seconds: int, hold_seconds: int, work_seconds: int, not_ready_seconds: int, occupancy: ?float, call_occupancy: ?float, utilization: ?float, availability: ?float, not_ready_rate: ?float, sessions: int, complete_sessions: int, incomplete_sessions: int, disconnections_observed: int, quality: array{has_gaps: bool, incomplete_sessions: bool, ready_missing: bool, components: array<string>}, provenance: array<string, string>}
     */
    public function execute(int $employeeId, CarbonInterface $from, CarbonInterface $to, int $gapThresholdSeconds = 900): array
    {
        $sessions = $this->reconstruct->execute($employeeId, $from, $to, $gapThresholdSeconds);

        $buckets = ['TALKING' => 0, 'HOLD' => 0, 'WORK' => 0, 'READY' => 0, 'NOT_READY' => 0];
        $complete = 0;

        foreach ($sessions as $session) {
            foreach ($session['states'] as $raw => $seconds) {
                $bucket = $this->mapState($raw);
                if ($bucket !== null) {
                    $buckets[$bucket] += $seconds;
                }
            }
            if ($session['status'] === 'complete') {
                $complete++;
            }
        }

        $talking = $buckets['TALKING'];
        $hold = $buckets['HOLD'];
        $work = $buckets['WORK'];
        $ready = $buckets['READY'];
        $notReady = $buckets['NOT_READY'];

        $productive = $talking + $hold + $work;
        $login = $productive + $ready + $notReady;
        $incomplete = count($sessions) - $complete;

        return [
            'login_seconds' => $login,
            'ready_seconds' => $ready,
            'talking_seconds' => $talking,
            'hold_seconds' => $hold,
            'work_seconds' => $work,
            'not_ready_seconds' => $notReady,
            'occupancy' => $ready > 0 ? round($productive / $ready * 100, 2) : null,
            'call_occupancy' => $ready > 0 ? round(($talking + $hold) / $ready * 100, 2) : null,
            'utilization' => $login > 0 ? round($productive / $login * 100, 2) : null,
            'availability' => $login > 0 ? round($ready / $login * 100, 2) : null,
            'not_ready_rate' => $login > 0 ? round($notReady / $login * 100, 2) : null,
            'sessions' => count($sessions),
            'complete_sessions' => $complete,
            'incomplete_sessions' => $incomplete,
            'disconnections_observed' => $complete,
            'quality' => [
                'has_gaps' => $incomplete > 0,
                'incomplete_sessions' => $incomplete > 0,
                'ready_missing' => $ready === 0,
                'components' => ['talking', 'hold', 'work', 'ready', 'not_ready'],
            ],
            'provenance' => [
                'talking' => 'agent_state_transitions.TALKING por deltas',
                'hold' => 'agent_state_transitions.HOLD por deltas',
                'work' => 'agent_state_transitions.WORK por deltas',
                'ready' => 'agent_state_transitions.READY+RESERVED por deltas',
                'numerator_occupancy' => 'talking+hold+work',
                'denominator_occupancy' => 'ready',
                'population' => 'polls del empleado en [from,to], gaps > umbral parten sesión',
            ],
        ];
    }

    /**
     * RESERVED cuenta como ready (llamada asignada, disponible en la práctica),
     * igual que GenerateAgentIntervalMetricsAction::mapState. Desconocidos a
     * not_ready con contabilización separada pendiente (flag en Fase 2).
     */
    private function mapState(string $rawState): ?string
    {
        return match (strtoupper(trim($rawState))) {
            'TALKING' => 'TALKING',
            'HOLD' => 'HOLD',
            'WORK' => 'WORK',
            'READY', 'RESERVED' => 'READY',
            'NOT_READY' => 'NOT_READY',
            'LOGOUT' => null,
            default => 'NOT_READY',
        };
    }
}
