<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Coaching;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Events\CoachingSessionCompleted;
use App\Modules\QualityModule\Models\CoachingSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CompleteCoachingSessionAction
{
    /**
     * @param  array{strengths?: string|null, opportunities?: string|null, supervisor_notes?: string|null, agreements?: string|null, follow_up_at?: string|null, agent_acknowledged?: bool}  $data
     */
    public function execute(CoachingSession $session, array $data = []): CoachingSession
    {
        $result = DB::transaction(function () use ($session, $data) {
            $locked = CoachingSession::with('evaluation')->lockForUpdate()->findOrFail($session->id);

            if (! in_array($locked->status, [CoachingStatus::Pending, CoachingStatus::Scheduled], true)) {
                throw new InvalidArgumentException('Solo una sesión pendiente o programada puede completarse.');
            }

            $locked->update([
                'status' => CoachingStatus::Completed,
                'completed_at' => now(),
                'strengths' => $data['strengths'] ?? $locked->strengths,
                'opportunities' => $data['opportunities'] ?? $locked->opportunities,
                'supervisor_notes' => $data['supervisor_notes'] ?? $locked->supervisor_notes,
                'agreements' => $data['agreements'] ?? $locked->agreements,
                'follow_up_at' => $data['follow_up_at'] ?? $locked->follow_up_at,
                'agent_acknowledged' => $data['agent_acknowledged'] ?? $locked->agent_acknowledged,
                'acknowledged_at' => ($data['agent_acknowledged'] ?? false) ? now() : $locked->acknowledged_at,
            ]);

            $needsFollowUp = $locked->follow_up_at !== null || $locked->openCommitments()->exists();

            if ($needsFollowUp) {
                $locked->update(['status' => CoachingStatus::FollowUpPending]);
            }

            $locked->evaluation->update([
                'feedback_status' => FeedbackStatus::Delivered,
            ]);

            AuditLog::log($locked, 'completed');

            return $locked->refresh();
        });

        CoachingSessionCompleted::dispatch($result);

        return $result;
    }
}
