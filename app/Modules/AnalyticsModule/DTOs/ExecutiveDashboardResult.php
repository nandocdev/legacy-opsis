<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\DTOs;

/**
 * Resultado del dashboard ejecutivo (Q1). Vacíos = null + dataQuality,
 * jamás ceros. Métricas bloqueadas se listan, no se calculan.
 */
readonly class ExecutiveDashboardResult
{
    /**
     * @param  array<string, int|float|null>  $kpis
     * @param  array<int, array<string, mixed>>  $byQueue
     * @param  array<int, array<string, mixed>>  $byUnit
     * @param  array<int, array<string, mixed>>  $evolution
     * @param  array<string, mixed>|null  $comparison
     * @param  array<string, mixed>  $dataQuality
     * @param  array<int, string>  $blockedMetrics
     */
    public function __construct(
        public array $kpis,
        public array $byQueue,
        public array $byUnit,
        public array $evolution,
        public ?array $comparison,
        public array $dataQuality,
        public array $blockedMetrics,
    ) {}

    public static function empty(string $reason): self
    {
        return new self(
            kpis: ['totalCalls' => null, 'answeredCalls' => null, 'ahtSeconds' => null, 'occupancy' => null, 'utilization' => null, 'availability' => null, 'activeAgents' => null, 'loginSeconds' => null],
            byQueue: [],
            byUnit: [],
            evolution: [],
            comparison: null,
            dataQuality: ['freshness' => null, 'complete' => false, 'reason' => $reason],
            blockedMetrics: ['skill', 'transfers', 'abandonRate', 'callsPerHour'],
        );
    }
}
