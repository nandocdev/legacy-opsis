<?php

declare(strict_types=1);

namespace App\Shared\Support\Metrics;

use App\Shared\DTOs\Operations\AgentStateBreakdownDTO;

/**
 * Composición única de los KPI diarios de un operador.
 *
 * Centraliza la combinación de las fórmulas canónicas para que la vista de
 * reporte diario y la persistencia en `daily_operator_reports` no diverjan.
 */
final class OperatorDayMetrics
{
    /**
     * @return array{occupancy_pct: float, productivity_pct: float, aht_seconds: ?float, handling_seconds: int}
     */
    public static function calculate(
        AgentStateBreakdownDTO $breakdown,
        int $handledCalls,
        int $callTalkSeconds,
        int $callHoldSeconds,
        int $callWorkSeconds,
    ): array {
        $connectedSeconds = $breakdown->connectedSeconds();
        $handlingSeconds = $callTalkSeconds + $callHoldSeconds + $callWorkSeconds;

        return [
            'occupancy_pct' => RealtimeMetrics::occupancy(
                $breakdown->talkSeconds,
                $breakdown->holdSeconds,
                $breakdown->acwSeconds,
                $connectedSeconds,
                $breakdown->auxiliarySeconds(),
            ),
            'productivity_pct' => RealtimeMetrics::productivity(
                $breakdown->productiveSeconds(),
                $connectedSeconds,
            ),
            'aht_seconds' => $handledCalls > 0
                ? ServiceQualityMetrics::aht($callTalkSeconds, $callHoldSeconds, $callWorkSeconds, $handledCalls)
                : null,
            'handling_seconds' => $handlingSeconds,
        ];
    }
}
