<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Listeners;

use App\Modules\WfmModule\Actions\ProcessShiftSwapAction;
use App\Modules\WfmModule\Events\ShiftSwapApproved;

final class ApplyShiftSwapToSchedule
{
    public function __construct(
        private ProcessShiftSwapAction $processShiftSwapAction
    ) {}

    /**
     * Maneja el evento de aprobación de intercambio de turno.
     *
     * Se ejecuta dentro de la transacción de aprobación para que un fallo del
     * swap revierta la aprobación. La idempotencia la garantiza processed_at
     * en ProcessShiftSwapAction (un reintento/redespacho no vuelve a aplicar).
     */
    public function handle(ShiftSwapApproved $event): void
    {
        $request = $event->shiftSwap;
        $approverId = $event->approverId;

        if (! $request) {
            return;
        }

        $this->processShiftSwapAction->execute((int) $request->id, (int) $approverId);
    }
}
