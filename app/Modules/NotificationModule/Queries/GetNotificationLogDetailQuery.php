<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\Models\NotificationLog;

class GetNotificationLogDetailQuery
{
    public function execute(int $id): NotificationLog
    {
        return NotificationLog::query()
            ->withCount('recipients')
            ->findOrFail($id);
    }
}
