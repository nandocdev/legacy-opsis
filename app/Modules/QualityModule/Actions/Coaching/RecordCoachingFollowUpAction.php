<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Coaching;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Models\CoachingSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RecordCoachingFollowUpAction
{
    /**
     * @param  array{followed_up_at?: string|null, progress: string, observations?: string|null, evidence?: string|null, next_action?: string|null, follow_up_at?: string|null}  $data
     */
    public function execute(CoachingSession $session, int $userId, array $data): CoachingSession
    {
        return DB::transaction(function () use ($session, $userId, $data) {
            $locked = CoachingSession::lockForUpdate()->findOrFail($session->id);

            if (! in_array($locked->status, [CoachingStatus::Completed, CoachingStatus::FollowUpPending], true)) {
                throw new InvalidArgumentException('La sesión no admite seguimiento en su estado actual.');
            }

            $locked->followUps()->create([
                'user_id' => $userId,
                'followed_up_at' => $data['followed_up_at'] ?? now(),
                'progress' => $data['progress'],
                'observations' => $data['observations'] ?? null,
                'evidence' => $data['evidence'] ?? null,
                'next_action' => $data['next_action'] ?? null,
            ]);

            $updates = [];

            if ($locked->status === CoachingStatus::Completed) {
                $updates['status'] = CoachingStatus::FollowUpPending;
            }

            if (isset($data['follow_up_at'])) {
                $updates['follow_up_at'] = $data['follow_up_at'];
            }

            if ($updates !== []) {
                $locked->update($updates);
            }

            AuditLog::log($locked, 'follow_up_recorded');

            return $locked->refresh();
        });
    }
}
