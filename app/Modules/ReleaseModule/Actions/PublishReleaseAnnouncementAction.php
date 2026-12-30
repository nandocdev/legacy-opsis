<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Actions;

use App\Modules\ReleaseModule\Enums\ReleaseStatus;
use App\Modules\ReleaseModule\Events\ReleasePublished;
use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use Illuminate\Support\Facades\DB;

class PublishReleaseAnnouncementAction
{
    public function execute(ReleaseAnnouncement $release, int $publisherId): ReleaseAnnouncement
    {
        return DB::transaction(function () use ($release, $publisherId): ReleaseAnnouncement {
            $release->update([
                'status' => ReleaseStatus::Published,
                'published_by' => $publisherId,
                'published_at' => $release->published_at ?? now(),
            ]);

            $fresh = $release->fresh();

            event(new ReleasePublished($fresh));

            return $fresh;
        });
    }
}
