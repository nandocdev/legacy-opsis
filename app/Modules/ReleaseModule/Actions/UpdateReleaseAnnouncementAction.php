<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Actions;

use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use Illuminate\Support\Facades\DB;

class UpdateReleaseAnnouncementAction
{
    /**
     * @param  array{version: string, title: string, summary: ?string}  $attributes
     */
    public function execute(ReleaseAnnouncement $release, array $attributes): ReleaseAnnouncement
    {
        return DB::transaction(function () use ($release, $attributes): ReleaseAnnouncement {
            $release->update([
                'version' => trim($attributes['version']),
                'title' => trim($attributes['title']),
                'summary' => isset($attributes['summary']) ? trim($attributes['summary']) : null,
            ]);

            return $release->fresh();
        });
    }
}
