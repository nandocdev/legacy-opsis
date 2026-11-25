<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Coaching;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Events\CoachingSessionScheduled;
use App\Modules\QualityModule\Models\CoachingSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ScheduleCoachingSessionAction
{
    public function execute(CoachingSession $session, string $scheduledAt): CoachingSession
    {
        $result = DB::transaction(function () use ($session, $scheduledAt) {
            $locked = CoachingSession::with('evaluation')->lockForUpdate()->findOrFail($session->id);

            if (! in_array($locked->status, [CoachingStatus::Pending, CoachingStatus::Scheduled], true)) {
                throw new InvalidArgumentException('La sesión no puede programarse en su estado actual.');
            }

            if ($locked->status === CoachingStatus::Pending) {
                $locked->status = CoachingStatus::Scheduled;
            }

            $locked->scheduled_at = $scheduledAt;
            $locked->save();

            $locked->evaluation->update([
                'feedback_status' => FeedbackStatus::Scheduled,
            ]);

            AuditLog::log($locked, 'scheduled');

            return $locked->refresh();
        });

        CoachingSessionScheduled::dispatch($result);

        return $result;
    }
}
