<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use Illuminate\Support\Facades\Gate;

class GetNotificationLogDeliverySummaryQuery
{
    /**
     * @return array{total:int,pending:int,sending:int,delivered:int,failed:int,skipped:int,cancelled:int}
     */
    public function execute(int $notificationLogId): array
    {
        Gate::authorize('admin.system');
        $counts = NotificationLogDelivery::query()
            ->whereHas('recipient', fn ($q) => $q->where('notification_log_id', $notificationLogId))
            ->selectRaw('count(*) as total')
            ->selectRaw("count(*) filter (where status = 'pending') as pending")
            ->selectRaw("count(*) filter (where status = 'sending') as sending")
            ->selectRaw("count(*) filter (where status = 'delivered') as delivered")
            ->selectRaw("count(*) filter (where status = 'failed') as failed")
            ->selectRaw("count(*) filter (where status = 'skipped') as skipped")
            ->selectRaw("count(*) filter (where status = 'cancelled') as cancelled")
            ->first();

        return [
            'total' => (int) ($counts->total ?? 0),
            'pending' => (int) ($counts->pending ?? 0),
            'sending' => (int) ($counts->sending ?? 0),
            'delivered' => (int) ($counts->delivered ?? 0),
            'failed' => (int) ($counts->failed ?? 0),
            'skipped' => (int) ($counts->skipped ?? 0),
            'cancelled' => (int) ($counts->cancelled ?? 0),
        ];
    }
}
