<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Jobs;

use App\Modules\ConnectModule\Actions\SyncCsqRealtimeStatsAction;
use App\Modules\ConnectModule\Events\SyncFailed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CuicRealtimeSyncJob implements ShouldQueue
{
    use Queueable;

    /**
     * Marca de vida de la cadena. El guardian programado solo siembra un job
     * nuevo cuando esta clave no existe (p. ej. tras reiniciar Horizon).
     */
    public const HEARTBEAT_KEY = 'connect:sync:chain:cuic-realtime';

    public const HEARTBEAT_TTL = 120;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct()
    {
        $this->onConnection('redis');
        $this->onQueue('realtime-sync');
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('cuic_realtime_sync'))->releaseAfter(5)->expireAfter(120)];
    }

    public function handle(SyncCsqRealtimeStatsAction $action): void
    {
        Cache::put(self::HEARTBEAT_KEY, now()->toIso8601String(), self::HEARTBEAT_TTL);

        try {
            $action->execute();
        } catch (\Exception $e) {
            Log::error('CuicRealtimeSync Failure: '.$e->getMessage());
            event(new SyncFailed('cuic:sync-realtime', $e->getMessage(), 1));
        } finally {
            self::dispatch()->delay(now()->addSeconds(15));
        }
    }
}
