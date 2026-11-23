<?php

declare(strict_types=1);

namespace App\Shared\Support\Metrics;

use App\Shared\DTOs\Operations\AgentStateBreakdownDTO;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Clasificación canónica de transiciones de estado de agentes.
 *
 * Cisco entrega los estados con formatos distintos según la fuente
 * (`Not Ready` vía CUIC, `NOT_READY` vía Finesse). Este helper normaliza ambos
 * y garantiza que cada segundo caiga en una sola categoría, evitando dobles
 * conteos entre "no disponible", almuerzo y descanso.
 */
final class AgentStateMetrics
{
    private const OFFLINE_STATES = ['OFFLINE', 'LOGOUT', 'LOGGED_OUT', 'LOGGEDOUT', 'UNKNOWN'];

    private const LUNCH_STATES = ['LUNCH', 'NOT_READY_LUNCH', 'NOT_READY_ALMUERZO'];

    private const BREAK_STATES = ['BREAK', 'NOT_READY_BREAK', 'NOT_READY_DESCANSO'];

    private const LUNCH_REASONS = ['LUNCH', 'ALMUERZO'];

    private const BREAK_REASONS = ['BREAK', 'DESCANSO'];

    /**
     * Construye el desglose de segundos a partir de las transiciones de un agente.
     *
     * Si se provee la fecha, las duraciones se recortan al final del día para no
     * atribuir a la jornada tiempo que ocurrió después de medianoche.
     *
     * @param  Collection<int, mixed>  $transitions
     */
    public static function breakdown(Collection $transitions, ?CarbonInterface $date = null): AgentStateBreakdownDTO
    {
        $seconds = [
            'talk' => 0,
            'ready' => 0,
            'hold' => 0,
            'acw' => 0,
            'reserved' => 0,
            'outbound' => 0,
            'not_ready' => 0,
            'lunch' => 0,
            'break' => 0,
            'offline' => 0,
            'other' => 0,
        ];

        $dayEnd = $date?->copy()->addDay()->startOfDay();

        foreach ($transitions as $transition) {
            $bucket = self::classify(
                self::value($transition, 'agent_state'),
                self::value($transition, 'reason_code'),
            );

            $duration = max(0, (int) self::value($transition, 'duration'));
            $transitionTime = self::value($transition, 'transition_time');

            if ($dayEnd !== null && $duration > 0 && $transitionTime !== null) {
                $start = Carbon::parse($transitionTime);
                $end = $start->copy()->addSeconds($duration);

                if ($end->gt($dayEnd)) {
                    $duration = max(0, $dayEnd->getTimestamp() - $start->getTimestamp());
                }
            }

            $seconds[$bucket] += $duration;
        }

        return new AgentStateBreakdownDTO(
            talkSeconds: $seconds['talk'],
            readySeconds: $seconds['ready'],
            holdSeconds: $seconds['hold'],
            acwSeconds: $seconds['acw'],
            reservedSeconds: $seconds['reserved'],
            outboundSeconds: $seconds['outbound'],
            notReadySeconds: $seconds['not_ready'],
            lunchSeconds: $seconds['lunch'],
            breakSeconds: $seconds['break'],
            offlineSeconds: $seconds['offline'],
            otherSeconds: $seconds['other'],
        );
    }

    /**
     * Determina la categoría única de una transición.
     *
     * @return string talk|ready|hold|acw|reserved|outbound|not_ready|lunch|break|offline|other
     */
    public static function classify(?string $state, ?string $reason = null): string
    {
        $normalizedState = self::normalize($state);
        $normalizedReason = self::normalize($reason);

        if (in_array($normalizedState, self::OFFLINE_STATES, true)) {
            return 'offline';
        }

        if (in_array($normalizedState, self::LUNCH_STATES, true)
            || ($normalizedState === 'NOT_READY' && in_array($normalizedReason, self::LUNCH_REASONS, true))) {
            return 'lunch';
        }

        if (in_array($normalizedState, self::BREAK_STATES, true)
            || ($normalizedState === 'NOT_READY' && in_array($normalizedReason, self::BREAK_REASONS, true))) {
            return 'break';
        }

        return match (true) {
            $normalizedState === 'TALKING' => 'talk',
            $normalizedState === 'READY' => 'ready',
            $normalizedState === 'HOLD' => 'hold',
            in_array($normalizedState, ['WORK', 'ACW'], true) => 'acw',
            $normalizedState === 'RESERVED' => 'reserved',
            $normalizedState === 'OUTBOUND' => 'outbound',
            $normalizedState === 'NOT_READY',
            str_starts_with($normalizedState, 'NOT_READY_') => 'not_ready',
            default => 'other',
        };
    }

    /**
     * Indica si el estado representa a un agente conectado al sistema.
     */
    public static function isConnectedState(?string $state): bool
    {
        return ! in_array(self::normalize($state), self::OFFLINE_STATES, true);
    }

    public static function normalize(?string $value): string
    {
        $value = strtoupper(trim((string) $value));

        return (string) preg_replace('/[\s\-]+/', '_', $value);
    }

    private static function value(mixed $transition, string $key): mixed
    {
        if (is_array($transition)) {
            return $transition[$key] ?? null;
        }

        return $transition->{$key} ?? null;
    }
}
