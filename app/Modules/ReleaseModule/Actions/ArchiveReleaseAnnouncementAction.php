<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Actions;

use App\Modules\ReleaseModule\Enums\ReleaseStatus;
use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use Illuminate\Support\Facades\DB;

class ArchiveReleaseAnnouncementAction
{
    public function execute(ReleaseAnnouncement $release): ReleaseAnnouncement
    {
        return DB::transaction(function () use ($release): ReleaseAnnouncement {
            $release->update([
                'status' => ReleaseStatus::Archived,
            ]);

            return $release->fresh();
        });
    }
}
