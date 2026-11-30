<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Jobs;

use App\Modules\ConnectModule\Actions\SyncCiscoTeamsWithOrganizationalUnitsAction;
use App\Modules\ConnectModule\Actions\SyncFinesseAgentStatesAction;
use App\Modules\ConnectModule\Services\OperatingWindowService;
use App\Modules\PersonnelModule\Actions\SyncEmployeeDataWithCiscoAction;
use App\Shared\Infrastructure\Cisco\CiscoFinesseClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CiscoSync implements ShouldQueue
{
    use Queueable;

    /**
     * Marca de vida de la cadena. El guardian programado solo siembra un job
     * nuevo cuando esta clave no existe (p. ej. tras reiniciar Horizon).
     */
    public const HEARTBEAT_KEY = 'connect:sync:chain:cisco';

    public const HEARTBEAT_TTL = 240;

    /**
     * El número de veces que se puede intentar el job.
     */
    public int $tries = 3;

    /**
     * El número de segundos antes de que el job aborte por timeout.
     */
    public int $timeout = 120;

    protected bool $syncMasterData;

    /**
     * Create a new job instance.
     *
     * @param  bool  $syncMasterData  Sincroniza nombres de perfiles y equipos (costoso, se recomienda hacer false en los subciclos)
     */
    public function __construct(bool $syncMasterData = false)
    {
        $this->syncMasterData = $syncMasterData;
        $this->onConnection('redis');
        $this->onQueue('realtime-sync');
    }

    /**
     * Get the middleware the job should pass through.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('cisco_sync'))->releaseAfter(10)->expireAfter(180)];
    }

    /**
     * Execute the job.
     */
    public function handle(
        CiscoFinesseClient $client,
        SyncFinesseAgentStatesAction $syncStatesAction,
        SyncEmployeeDataWithCiscoAction $syncDataAction,
        ?OperatingWindowService $operatingWindow = null,
        ?SyncCiscoTeamsWithOrganizationalUnitsAction $syncTeamsAction = null,
    ): void {
        $operatingWindow ??= app(OperatingWindowService::class);

        if (! $operatingWindow->isOpen(now(), OperatingWindowService::REALTIME)) {
            Log::info('CiscoSync: Fuera de horario de trabajo. El Job se detendrá. (Debe ser reactivado por el Scheduler a las 5 AM)');

            return;
        }

        Cache::put(self::HEARTBEAT_KEY, now()->toIso8601String(), self::HEARTBEAT_TTL);

        if ($this->syncMasterData) {
            try {
                $syncTeamsAction ??= app(SyncCiscoTeamsWithOrganizationalUnitsAction::class);
                $teamStats = $syncTeamsAction->execute();
                Log::info("CiscoSync Teams Mapping: Total: {$teamStats['total']}, Synced: {$teamStats['synced']}, Unmapped: {$teamStats['unmapped']}, Errors: {$teamStats['errors']}");
            } catch (\Throwable $e) {
                Log::warning('CiscoSync: No se pudieron mapear los equipos Cisco: '.$e->getMessage());
            }

            try {
                $dataStats = $syncDataAction->execute();
                Log::info("CiscoSync Master Data: Procesados: {$dataStats['total_cisco_users']}, Actualizados: {$dataStats['updated_employees']}, Desajustes: {$dataStats['team_mismatches']}");
            } catch (\Throwable $e) {
                Log::warning('CiscoSync: No se pudieron sincronizar los datos maestros: '.$e->getMessage());
            }
        }

        try {
            $syncStatesAction->execute();
        } catch (\Throwable $e) {
            Log::error('CiscoSync Failure: '.$e->getMessage());
        } finally {
            // El job diario de datos maestros es one-shot: no debe crear una
            // segunda cadena. El guardian del scheduler siembra la cadena.
            if (! $this->syncMasterData) {
                self::dispatch(false)->delay(now()->addSeconds(5));
            }
        }
    }
}
