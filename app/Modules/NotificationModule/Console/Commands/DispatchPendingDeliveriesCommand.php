<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Console\Commands;

use App\Modules\NotificationModule\Actions\DispatchPendingDeliveriesAction;
use Illuminate\Console\Command;

// NTF-011: Encola entregas pendientes. Pensado para scheduler/worker operativo:
// `notifications:dispatch-pending --limit=100`. Reejecutable e idempotente.
final class DispatchPendingDeliveriesCommand extends Command
{
    protected $signature = 'notifications:dispatch-pending {--limit=100 : Máximo de entregas a encolar}';

    protected $description = 'Encola entregas de notificación pendientes y recupera abandonadas';

    public function handle(DispatchPendingDeliveriesAction $dispatcher): int
    {
        $result = $dispatcher->execute((int) $this->option('limit'));

        $this->info("Encoladas: {$result->dispatched}. Recuperadas: {$result->recovered}.");

        return self::SUCCESS;
    }
}
