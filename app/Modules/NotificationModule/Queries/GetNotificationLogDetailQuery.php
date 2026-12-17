<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\Models\NotificationLog;
use Illuminate\Support\Facades\Gate;

class GetNotificationLogDetailQuery
{
    public function execute(int $id): NotificationLog
    {
        Gate::authorize('admin.system');

        return NotificationLog::query()
            ->withCount('recipients')
            ->findOrFail($id);
    }
}
