<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Coaching;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Models\CoachingSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CancelCoachingSessionAction
{
    public function execute(CoachingSession $session, ?string $reason = null): CoachingSession
    {
        return DB::transaction(function () use ($session, $reason) {
            $locked = CoachingSession::with('evaluation')->lockForUpdate()->findOrFail($session->id);

            if (! in_array($locked->status, [CoachingStatus::Pending, CoachingStatus::Scheduled], true)) {
                throw new InvalidArgumentException('Solo una sesión pendiente o programada puede cancelarse.');
            }

            $locked->update([
                'status' => CoachingStatus::Cancelled,
                'supervisor_notes' => $reason ?? $locked->supervisor_notes,
            ]);

            $hasOtherActive = CoachingSession::where('evaluation_id', $locked->evaluation_id)
                ->where('id', '!=', $locked->id)
                ->whereNotIn('status', [CoachingStatus::Cancelled->value, CoachingStatus::Closed->value])
                ->exists();

            if (! $hasOtherActive) {
                $locked->evaluation->update(['feedback_status' => FeedbackStatus::Pending]);
            }

            AuditLog::log($locked, 'cancelled');

            return $locked->refresh();
        });
    }
}
