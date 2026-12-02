<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Console\Commands;

use App\Modules\NotificationModule\Actions\DispatchPendingDeliveriesAction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

// NTF-011: Encola entregas pendientes. Pensado para scheduler/worker operativo:
// `notifications:dispatch-pending --limit=100`. Reejecutable e idempotente.
final class DispatchPendingDeliveriesCommand extends Command
{
    protected $signature = 'notifications:dispatch-pending {--limit=100 : Máximo de entregas a encolar}';

    protected $description = 'Encola entregas de notificación pendientes y recupera abandonadas';

    public function handle(DispatchPendingDeliveriesAction $dispatcher): int
    {
        $startedAt = microtime(true);
        $limit = max((int) $this->option('limit'), 1);

        try {
            $result = $dispatcher->execute($limit);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            $this->info("Encoladas: {$result->dispatched}. Recuperadas: {$result->recovered}.");

            Log::info('notification.dispatch.completed', [
                'limit' => $limit,
                'examined_pending_due' => $result->pendingDue,
                'eligible' => $result->eligible,
                'dispatched' => $result->dispatched,
                'stale_recovered' => $result->recovered,
                'duration_ms' => $durationMs,
                'outcome' => 'success',
            ]);

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            Log::error('notification.dispatch.failed', [
                'limit' => $limit,
                'duration_ms' => $durationMs,
                'outcome' => 'failure',
                'error_class' => $e::class,
            ]);

            $this->error('Error al despachar notificaciones.');

            throw $e;
        }
    }
}
