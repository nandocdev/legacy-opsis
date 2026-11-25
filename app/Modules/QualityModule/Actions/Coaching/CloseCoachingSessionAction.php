<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Coaching;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Models\CoachingSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CloseCoachingSessionAction
{
    public function execute(CoachingSession $session): CoachingSession
    {
        return DB::transaction(function () use ($session) {
            $locked = CoachingSession::with('evaluation')->lockForUpdate()->findOrFail($session->id);

            if (! in_array($locked->status, [CoachingStatus::Completed, CoachingStatus::FollowUpPending], true)) {
                throw new InvalidArgumentException('La sesión debe estar realizada o en seguimiento para cerrarse.');
            }

            if ($locked->openCommitments()->exists()) {
                throw new InvalidArgumentException('No se puede cerrar una sesión con compromisos abiertos.');
            }

            $locked->update([
                'status' => CoachingStatus::Closed,
                'closed_at' => now(),
            ]);

            $locked->evaluation->update([
                'feedback_status' => FeedbackStatus::Closed,
            ]);

            AuditLog::log($locked, 'closed');

            return $locked->refresh();
        });
    }
}
