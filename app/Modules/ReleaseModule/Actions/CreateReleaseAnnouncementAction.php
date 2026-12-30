<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Actions;

use App\Modules\ReleaseModule\DTOs\ReleaseAnnouncementDTO;
use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use Illuminate\Support\Facades\DB;

class CreateReleaseAnnouncementAction
{
    public function execute(ReleaseAnnouncementDTO $dto): ReleaseAnnouncement
    {
        return DB::transaction(function () use ($dto): ReleaseAnnouncement {
            $existing = ReleaseAnnouncement::query()
                ->where('commit_sha', $dto->commitSha)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            return ReleaseAnnouncement::query()->create([
                'version' => $dto->version,
                'title' => $dto->title,
                'summary' => $dto->summary,
                'changes' => $dto->changes,
                'commit_sha' => $dto->commitSha,
                'previous_sha' => $dto->previousSha,
                'status' => $dto->status,
            ]);
        });
    }
}
