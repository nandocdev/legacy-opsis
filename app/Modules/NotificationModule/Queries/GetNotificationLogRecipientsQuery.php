<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use Illuminate\Database\Eloquent\Collection;

// NTF-008: Destinatarios de un log, con usuario precargado. Solo campos del esquema.
class GetNotificationLogRecipientsQuery
{
    /**
     * @return Collection<int, NotificationLogRecipient>
     */
    public function execute(int $logId, ?string $status = null): Collection
    {
        return NotificationLogRecipient::query()
            ->where('notification_log_id', $logId)
            ->when($status !== null, fn ($q) => $q->where('status', $status))
            ->with('user')
            ->orderBy('id')
            ->get();
    }
}
