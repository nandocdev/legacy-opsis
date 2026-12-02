<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class ListNotificationLogDeliveriesQuery
{
    public function execute(int $notificationLogId, int $perPage = 15): LengthAwarePaginator
    {
        Gate::authorize('admin.system');

        return NotificationLogDelivery::query()
            ->select([
                'id',
                'notification_log_recipient_id',
                'channel',
                'status',
                'attempts',
                'next_retry_at',
                'sent_at',
                'delivered_at',
                'failed_at',
                'external_message_id',
                'last_error',
                'created_at',
            ])
            ->with(['recipient:id,notification_log_id,user_id,status', 'recipient.user:id,name,email'])
            ->whereHas('recipient', fn ($q) => $q->where('notification_log_id', $notificationLogId))
            ->orderBy('id')
            ->paginate($perPage);
    }
}
