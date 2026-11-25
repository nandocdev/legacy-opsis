<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Coaching;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Models\CoachingSession;
use Illuminate\Support\Facades\DB;

final class UpdateCoachingSessionAction
{
    /**
     * @param  array{strengths?: string|null, opportunities?: string|null, supervisor_notes?: string|null, agreements?: string|null, follow_up_at?: string|null}  $data
     */
    public function execute(CoachingSession $session, array $data): CoachingSession
    {
        return DB::transaction(function () use ($session, $data) {
            $locked = CoachingSession::lockForUpdate()->findOrFail($session->id);

            if (! in_array($locked->status, [CoachingStatus::Pending, CoachingStatus::Scheduled], true)) {
                throw new \DomainException('Solo se puede editar una sesión pendiente o programada.');
            }

            $locked->update([
                'strengths' => $data['strengths'] ?? $locked->strengths,
                'opportunities' => $data['opportunities'] ?? $locked->opportunities,
                'supervisor_notes' => $data['supervisor_notes'] ?? $locked->supervisor_notes,
                'agreements' => $data['agreements'] ?? $locked->agreements,
                'follow_up_at' => $data['follow_up_at'] ?? $locked->follow_up_at,
            ]);

            AuditLog::log($locked, 'updated');

            return $locked->refresh();
        });
    }
}
