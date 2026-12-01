<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Actions;

use App\Modules\NotificationModule\DTOs\DispatchResult;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;

// NTF-011: Localiza entregas elegibles y encola su Job. Idempotente y reejecutable:
// la guarda real es el reclamo condicional del Job; encolar de más es inofensivo.
// 1) Recupera `sending` abandonados (updated_at más viejo que el timeout) → pending.
// 2) Encola `pending` vencidos (next_retry_at nulo o pasado), en lotes.
final class DispatchPendingDeliveriesAction
{
    public function execute(int $limit = 100): DispatchResult
    {
        $recovered = NotificationLogDelivery::query()
            ->where('status', 'sending')
            ->where('updated_at', '<', now()->subSeconds($this->processingTimeout()))
            ->update(['status' => 'pending', 'next_retry_at' => null, 'updated_at' => now()]);

        $ids = NotificationLogDelivery::query()
            ->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now()))
            ->orderBy('id')
            ->limit(max($limit, 1))
            ->pluck('id');

        foreach ($ids as $id) {
            ProcessNotificationDeliveryJob::dispatch($id);
        }

        return new DispatchResult($ids->count(), $recovered);
    }

    private function processingTimeout(): int
    {
        return (int) config('notifications.delivery.processing_timeout_seconds', 900);
    }
}
