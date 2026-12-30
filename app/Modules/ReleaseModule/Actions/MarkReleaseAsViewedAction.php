<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Actions;

use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use App\Modules\ReleaseModule\Models\UserReleaseView;
use Illuminate\Support\Facades\DB;

class MarkReleaseAsViewedAction
{
    public function execute(ReleaseAnnouncement $release, int $userId): UserReleaseView
    {
        return DB::transaction(function () use ($release, $userId): UserReleaseView {
            return UserReleaseView::query()->firstOrCreate(
                [
                    'user_id' => $userId,
                    'release_id' => $release->id,
                ],
                [
                    'viewed_at' => now(),
                ],
            );
        });
    }
}
