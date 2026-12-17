<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\DTOs;

/**
 * Resultado de distribución de estados (Q4). Tiempos por deltas entre polls;
 * duration de origen se ignora (siempre 0 en realtime).
 */
readonly class StateDistributionResult
{
    /**
     * @param  array<string, int>  $buckets
     * @param  array<int, array<string, mixed>>  $byReason
     * @param  array<int, array<string, mixed>>  $sessions
     * @param  array<string, mixed>  $disconnections
     * @param  array<string, mixed>  $quality
     */
    public function __construct(
        public array $buckets,
        public array $byReason,
        public array $sessions,
        public array $disconnections,
        public array $quality,
        public bool $dataAvailable,
    ) {}

    public static function empty(): self
    {
        return new self([], [], [], ['observed' => 0, 'unexpected' => null, 'note' => 'Sin telemetría de plataforma: inesperadas no computables.'], ['incompleteSessions' => 0, 'gaps' => 0, 'readyMissing' => true], false);
    }
}
