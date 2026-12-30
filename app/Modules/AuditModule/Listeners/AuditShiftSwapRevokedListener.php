<?php

declare(strict_types=1);

namespace App\Modules\AuditModule\Listeners;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\WfmModule\Events\ShiftSwapRevoked;
use Illuminate\Contracts\Queue\ShouldQueue;

class AuditShiftSwapRevokedListener implements ShouldQueue
{
    public bool $afterCommit = true;

    public function handle(ShiftSwapRevoked $event): void
    {
        $swap = $event->shiftSwap;

        AuditLog::create([
            'entity_type' => get_class($swap),
            'entity_id' => $swap->id ?? null,
            'action' => 'shift_swap.revoked',
            'before' => ['status' => 'approved'],
            'after' => $swap?->toArray(),
            'ip_address' => null,
            'user_id' => $event->revokerId,
        ]);
    }
}
