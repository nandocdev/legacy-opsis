<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\DTOs;

/**
 * Datos agregados para el encabezado, los gráficos y las secciones de
 * supervisión del reporte diario.
 *
 * No contiene fórmulas de negocio nuevas: reutiliza los valores ya calculados
 * por operador y las fórmulas canónicas de `RealtimeMetrics`/`ServiceQualityMetrics`.
 */
final readonly class DailyReportSummaryDTO
{
    /**
     * @param  array<int, array{label: string, minutes: int}>  $stateDistribution
     * @param  array{categories: array<int, string>, offered: array<int, int>, handled: array<int, int>, has_data: bool, peak_label: ?string, peak_value: int}  $hourlyCalls
     * @param  array<int, array<string, mixed>>  $queueRows
     * @param  array<int, array<string, mixed>>  $teamRows
     * @param  array<int, array<string, mixed>>  $lateRows
     * @param  array<int, array<string, mixed>>  $exceptionRows
     * @param  array<int, array<string, mixed>>  $incompleteRows
     */
    public function __construct(
        public int $operatorsTotal,
        public int $operatorsScheduled,
        public int $operatorsConnected,
        public int $callsOffered,
        public int $callsHandled,
        public int $callsAbandoned,
        public ?float $ahtSeconds,
        public float $occupancyPct,
        public float $productivityPct,
        public int $incidentsCount,
        public int $lateCount,
        public int $exceptionCount,
        public int $incompleteCount,
        public int $connectedSeconds,
        public int $auxSeconds,
        public int $productiveSeconds,
        public array $stateDistribution,
        public array $hourlyCalls,
        public array $queueRows,
        public array $teamRows,
        public array $lateRows,
        public array $exceptionRows,
        public array $incompleteRows,
        public ?string $lastTelemetryUpdate,
    ) {}

    public function activeRatioPct(): float
    {
        if ($this->operatorsScheduled <= 0) {
            return 0.0;
        }

        return round(min(100.0, ($this->operatorsConnected / $this->operatorsScheduled) * 100), 1);
    }

    public static function empty(?string $lastTelemetryUpdate = null): self
    {
        return new self(
            operatorsTotal: 0,
            operatorsScheduled: 0,
            operatorsConnected: 0,
            callsOffered: 0,
            callsHandled: 0,
            callsAbandoned: 0,
            ahtSeconds: null,
            occupancyPct: 0.0,
            productivityPct: 0.0,
            incidentsCount: 0,
            lateCount: 0,
            exceptionCount: 0,
            incompleteCount: 0,
            connectedSeconds: 0,
            auxSeconds: 0,
            productiveSeconds: 0,
            stateDistribution: [],
            hourlyCalls: [
                'categories' => [],
                'offered' => [],
                'handled' => [],
                'has_data' => false,
                'peak_label' => null,
                'peak_value' => 0,
            ],
            queueRows: [],
            teamRows: [],
            lateRows: [],
            exceptionRows: [],
            incompleteRows: [],
            lastTelemetryUpdate: $lastTelemetryUpdate,
        );
    }

    public function handledRatioPct(): float
    {
        if ($this->callsOffered <= 0) {
            return 0.0;
        }

        return round(min(100.0, ($this->callsHandled / $this->callsOffered) * 100), 1);
    }
}
