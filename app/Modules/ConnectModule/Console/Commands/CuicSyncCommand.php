<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Console\Commands;

use App\Modules\ConnectModule\Actions\ResolveCuicSyncWindowAction;
use App\Modules\ConnectModule\Actions\SyncCuicDataAction;
use App\Modules\ConnectModule\Actions\SyncQueuesFromFinesseAction;
use App\Modules\ConnectModule\Models\SyncCheckpoint;
use App\Modules\OperationsModule\Actions\ReconcileEmployeeAttendanceAction;
use App\Shared\Contracts\Employees\EmployeeRepositoryInterface;
use App\Modules\ConnectModule\Events\SyncFailed;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class CuicSyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cuic:sync 
                            {--minutes=60 : Cantidad de minutos hacia atrás para sincronizar (solo sin checkpoint)}
                            {--from= : Fecha de inicio (Y-m-d H:i:s); requiere --to}
                            {--to= : Fecha de fin (Y-m-d H:i:s); requiere --from}
                            {--loop : Ejecutar en bucle infinito}
                            {--interval=300 : Intervalo en segundos entre cada sincronización (default 5 min)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sincronización incremental de datos desde Cisco CUIC (Patrón ETL)';

    /**
     * Execute the console command.
     */
    public function handle(
        SyncCuicDataAction $action,
        ResolveCuicSyncWindowAction $windowAction,
    ): int {
        if ($this->option('loop')) {
            $this->info('=== Iniciando Sincronización CUIC ETL Continua (Ctrl+C para detener) ===');
            $interval = (int) $this->option('interval');

            while (true) {
                $this->performSync($action, $windowAction);
                $this->line("Esperando {$interval}s para el próximo ciclo...");
                sleep($interval);
            }
        }

        $this->info('=== Iniciando Sincronización CUIC ETL Única ===');

        return $this->performSync($action, $windowAction);
    }

    private function performSync(SyncCuicDataAction $action, ResolveCuicSyncWindowAction $windowAction): int
    {
        if (Cache::has(SyncCuicDataAction::BACKFILL_FLAG_KEY)) {
            $this->warn('Backfill histórico de CUIC en curso; se omite el ETL incremental.');

            return self::SUCCESS;
        }

        $lock = Cache::lock(
            SyncCuicDataAction::ETL_LOCK_KEY,
            (int) config('contact-center.cuic.sync.lock_seconds', 900)
        );

        if (! $lock->get()) {
            $this->warn('Otra sincronización CUIC está en curso; se omite este ciclo.');

            return self::SUCCESS;
        }

        try {
            return $this->runSync($action, $windowAction);
        } finally {
            $lock->release();
        }
    }

    private function runSync(SyncCuicDataAction $action, ResolveCuicSyncWindowAction $windowAction): int
    {
        try {
            app(SyncQueuesFromFinesseAction::class)->execute();
        } catch (\Throwable $e) {
            Log::warning('[CUIC-SYNC] Error en sync de colas Finesse: '.$e->getMessage());
            event(new SyncFailed(
                source: 'Finesse Sync Queues',
                message: $e->getMessage(),
                consecutiveFailures: 1
            ));
        }

        try {
            $from = $this->option('from') ? Carbon::parse((string) $this->option('from')) : null;
            $to = $this->option('to') ? Carbon::parse((string) $this->option('to')) : null;
            $window = $windowAction->execute($from, $to);
        } catch (\Throwable $e) {
            $this->error('Rango de sincronización inválido: '.$e->getMessage());

            return self::FAILURE;
        }

        $start = $window->start;
        $end = $window->end;

        $this->line('['.now()->format('H:i:s')."] Rango: <comment>{$start->toDateTimeString()}</comment> a <comment>{$end->toDateTimeString()}</comment>");

        if ($window->clamped) {
            $this->warn('El cursor era más antiguo que el backfill máximo; se recortó la ventana.');
        }

        try {
            $stats = $action->execute($start, $end);

            $statsOutput = $stats;
            $statsOutput['transitions'] = count($stats['transitions'] ?? []);

            $this->table(
                ['Tipo de Datos', 'Registros'],
                array_map(fn ($k, $v) => [ucfirst($k), $v], array_keys($statsOutput), array_values($statsOutput))
            );

            // Trigger reconciliation for today and yesterday if transitions were synced
            $employeeIdsWithTransitions = $stats['transitions'] ?? [];
            if (! empty($employeeIdsWithTransitions)) {
                $this->line('Iniciando reconciliación de asistencia post-sync para '.count($employeeIdsWithTransitions).' empleados...');
                $reconcileAction = app(ReconcileEmployeeAttendanceAction::class);
                $employeeRepo = app(EmployeeRepositoryInterface::class);

                foreach ([now(), now()->subDay()] as $date) {
                    foreach ($employeeIdsWithTransitions as $employeeId) {
                        $employee = $employeeRepo->find($employeeId);
                        if ($employee) {
                            $reconcileAction->execute($employee, $date);
                        }
                    }
                }
                $this->info('Reconciliación completada.');
            }

            if (! $window->explicit) {
                SyncCheckpoint::updateOrCreate(
                    ['source' => SyncCheckpoint::CUIC_ETL],
                    ['cursor_at' => $end, 'last_run_at' => now()]
                );
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Error durante la sincronización: '.$e->getMessage());

            Log::error('[CUIC-SYNC] Fallo en comando', [
                'error' => $e->getMessage(),
            ]);

            event(new SyncFailed(
                source: 'CUIC Sync',
                message: $e->getMessage(),
                consecutiveFailures: 1
            ));

            return self::FAILURE;
        }
    }
}
