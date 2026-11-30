<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Listeners;

use App\Modules\AnalyticsModule\Actions\SyncEmployeeSnapshotOnAssignmentAction;

/**
 * Sincroniza el snapshot SCD2 ante eventos de adscripción organizacional.
 *
 * Sincrónico y transaccional: corre en la misma transacción que publica el
 * evento, por lo que un rollback descarta asignación y snapshot juntos.
 * La idempotencia vive en la Action (reintentos y doble despacho son no-op).
 */
final class SyncEmployeeSnapshotListener
{
    public function __construct(
        private readonly SyncEmployeeSnapshotOnAssignmentAction $sync,
    ) {}

    public function handle(object $event): void
    {
        if (! isset($event->employeeId)) {
            return;
        }

        $this->sync->execute((int) $event->employeeId);
    }
}
