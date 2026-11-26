<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\DTOs\RecordCalibrationDiscussionEntryDTO;
use App\Modules\QualityModule\Enums\CalibrationDiscrepancyStatus;
use App\Modules\QualityModule\Enums\CalibrationDiscussionEntryType;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationDiscussionEntry;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class RecordCalibrationDiscussionEntryAction
{
    public function execute(
        CalibrationSession $session,
        CalibrationDiscrepancy $discrepancy,
        RecordCalibrationDiscussionEntryDTO $dto,
    ): CalibrationDiscussionEntry {
        Gate::authorize('discuss', $session);

        return DB::transaction(function () use ($session, $discrepancy, $dto) {
            $lockedSession = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== CalibrationSessionStatus::Reviewing) {
                throw new InvalidArgumentException('La discusión solo está disponible durante la revisión de la calibración.');
            }

            $locked = CalibrationDiscrepancy::lockForUpdate()->findOrFail($discrepancy->id);

            if ($locked->calibration_session_id !== $lockedSession->id) {
                throw new InvalidArgumentException('La discrepancia no pertenece a la sesión.');
            }

            if ($locked->status->isFinal()) {
                throw new InvalidArgumentException('La discrepancia ya tiene un desenlace final.');
            }

            if ($dto->entryType === CalibrationDiscussionEntryType::StatusChange) {
                throw new InvalidArgumentException('El cambio de estado se registra mediante la acción de discusión o resolución.');
            }

            if ($dto->entryType === CalibrationDiscussionEntryType::Decision
                && ! Gate::allows('resolve', $lockedSession)) {
                throw new InvalidArgumentException('Solo el facilitador autorizado puede registrar decisiones.');
            }

            $participant = $this->resolveParticipant($lockedSession, $dto->participantId);

            if ($dto->entryType === CalibrationDiscussionEntryType::Position && $participant === null) {
                throw new InvalidArgumentException('La postura debe estar asociada a un participante.');
            }

            $entry = CalibrationDiscussionEntry::create([
                'calibration_session_id' => $lockedSession->id,
                'calibration_discrepancy_id' => $locked->id,
                'calibration_participant_id' => $participant?->id,
                'author_id' => auth()->id(),
                'entry_type' => $dto->entryType,
                'body' => $dto->body,
                'metadata' => $dto->metadata,
            ]);

            if ($locked->status === CalibrationDiscrepancyStatus::Open) {
                $locked->update([
                    'status' => CalibrationDiscrepancyStatus::Discussed,
                    'discussion_started_at' => $locked->discussion_started_at ?? now(),
                ]);

                AuditLog::log($locked, 'updated');
            }

            AuditLog::log($entry, 'created');

            return $entry->load(['author', 'participant.user']);
        });
    }

    private function resolveParticipant(CalibrationSession $session, ?string $participantId): ?CalibrationParticipant
    {
        if ($participantId === null) {
            return CalibrationParticipant::where('calibration_session_id', $session->id)
                ->where('user_id', auth()->id())
                ->where('status', '!=', 'withdrawn')
                ->first();
        }

        $participant = CalibrationParticipant::where('calibration_session_id', $session->id)
            ->whereKey($participantId)
            ->firstOrFail();

        $isOwnRecord = $participant->user_id === auth()->id();

        if (! $isOwnRecord && ! Gate::allows('resolve', $session)) {
            throw new InvalidArgumentException('No puede registrar intervenciones de otro participante.');
        }

        return $participant;
    }
}
