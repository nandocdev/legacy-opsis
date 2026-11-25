<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Actions;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CsqRealtimeStat;
use App\Modules\ConnectModule\Services\CuicReportService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SyncCsqRealtimeStatsAction
{
    public const LOCK_KEY = 'connect:sync:csq-realtime';

    public const LOCK_TTL = 90;

    public function __construct(
        private readonly CuicReportService $cuic
    ) {}

    public function execute(): int
    {
        $lock = Cache::lock(self::LOCK_KEY, self::LOCK_TTL);

        if (! $lock->get()) {
            Log::debug('[CUIC-REALTIME] Sincronización de CSQ ya en curso; se omite este ciclo.');

            return 0;
        }

        try {
            return $this->run();
        } finally {
            $lock->release();
        }
    }

    private function run(): int
    {
        $queues = CallQueue::activeNames();

        if (empty($queues)) {
            Log::warning('[CUIC-REALTIME] No hay colas activas configuradas para sincronizar.');

            return 0;
        }

        $rows = $this->cuic->executeRealtimeSnapshot('voice_csq_summary', $queues);
        $skipped = 0;

        $upserts = $rows->map(function ($row) use (&$skipped) {
            // CUIC a veces devuelve las filas como JSON strings dentro del array 'data'
            if (is_string($row)) {
                $decoded = json_decode($row, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $row = $decoded;
                }
            }

            if (! is_array($row)) {
                Log::warning('[CUIC-REALTIME] Fila inválida recibida (no es array ni JSON): '.gettype($row));

                return null;
            }

            $stats = $row['VoiceIAQStats'] ?? [];
            $csqName = $stats['esdName'] ?? null;

            // 'Unknown' colisionaba con la UNIQUE de csq_name y sobrescribía colas reales.
            if (! is_string($csqName) || $csqName === '') {
                $skipped++;

                return null;
            }

            return [
                'csq_name' => $csqName,
                'calls_waiting' => (int) ($stats['nWaitingContacts'] ?? 0),
                'longest_call_in_queue' => round(((float) ($stats['longestWaitDuration'] ?? 0)) / 1000, 2), // ms → segundos
                'agents_logged_on' => (int) ($stats['nResourcesLoggedIn'] ?? 0),
                'agents_talking' => (int) ($stats['nInSessionResources'] ?? 0),
                'agents_ready' => (int) ($stats['nAvailResources'] ?? 0),
                'agents_not_ready' => (int) ($stats['nUnavailResources'] ?? 0),
                'agents_after_call_work' => (int) ($stats['nWorkResources'] ?? 0),
                'agents_reserved' => (int) ($stats['nSelectedResources'] ?? 0),

                // SL y acumulados
                'service_level_short_term' => (float) ($stats['nSLAPercentageHighThreshold'] ?? 0),
                'service_level_long_term' => (float) ($stats['nSLAPercentageLowThreshold'] ?? 0),
                'calls_abandoned_since_midnight' => (int) ($stats['nAbandonedContacts'] ?? 0),
                'calls_handled_since_midnight' => (int) ($stats['nHandledContacts'] ?? 0),
                'total_calls_since_midnight' => (int) ($stats['nTotalContacts'] ?? 0),

                'metadata' => json_encode($row),
                'updated_at' => now(),
            ];
        })->filter() // Eliminar nulos
            ->toArray();

        if ($skipped > 0) {
            Log::warning("[CUIC-REALTIME] {$skipped} filas omitidas por falta de VoiceIAQStats.esdName.");
        }

        if (empty($upserts)) {
            return 0;
        }

        CsqRealtimeStat::upsert(
            $upserts,
            ['csq_name'],
            [
                'calls_waiting', 'longest_call_in_queue', 'agents_logged_on', 'agents_talking',
                'agents_ready', 'agents_not_ready', 'agents_after_call_work', 'agents_reserved',
                'service_level_short_term', 'service_level_long_term', 'calls_abandoned_since_midnight',
                'calls_handled_since_midnight', 'total_calls_since_midnight', 'metadata', 'updated_at',
            ]
        );

        return count($upserts);

    }
}
