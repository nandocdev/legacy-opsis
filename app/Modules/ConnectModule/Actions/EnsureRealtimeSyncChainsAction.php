<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Actions;

use App\Modules\ConnectModule\Jobs\CiscoSync;
use App\Modules\ConnectModule\Jobs\CuicRealtimeSyncJob;
use App\Modules\ConnectModule\Services\OperatingWindowService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Guardian de las cadenas de sincronización en tiempo real.
 *
 * Los jobs se re-encadenan a sí mismos (5s/15s). Si Horizon se reinicia, la
 * cadena muere; este guardian (cada minuto desde el scheduler) la vuelve a
 * sembrar solo cuando el heartbeat expiró, evitando duplicar cadenas.
 */
final class EnsureRealtimeSyncChainsAction
{
    public function __construct(
        private readonly OperatingWindowService $operatingWindow,
    ) {}

    /**
     * @return array<int, string> Cadenas sembradas en esta ejecución
     */
    public function execute(): array
    {
        $seeded = [];

        if ($this->operatingWindow->isOpen(now(), OperatingWindowService::REALTIME)
            && ! Cache::has(CiscoSync::HEARTBEAT_KEY)) {
            CiscoSync::dispatch(false);
            $seeded[] = 'cisco';
        }

        if (! Cache::has(CuicRealtimeSyncJob::HEARTBEAT_KEY)) {
            CuicRealtimeSyncJob::dispatch();
            $seeded[] = 'cuic-realtime';
        }

        if ($seeded !== []) {
            Log::info('[SYNC] Cadenas de sincronización sembradas por el guardian.', [
                'chains' => $seeded,
            ]);
        }

        return $seeded;
    }
}
