<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\DTOs\ResolveCalibrationDiscrepancyDTO;
use App\Modules\QualityModule\Enums\CalibrationDiscrepancyStatus;
use App\Modules\QualityModule\Enums\CalibrationDiscussionEntryType;
use App\Modules\QualityModule\Enums\CalibrationOutcome;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationDiscussionEntry;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class ResolveCalibrationDiscrepancyAction
{
    public function execute(
        CalibrationSession $session,
        CalibrationDiscrepancy $discrepancy,
        ResolveCalibrationDiscrepancyDTO $dto,
    ): CalibrationDiscrepancy {
        Gate::authorize('resolve', $session);

        return DB::transaction(function () use ($session, $discrepancy, $dto) {
            $lockedSession = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== CalibrationSessionStatus::Reviewing) {
                throw new InvalidArgumentException('Solo se pueden resolver discrepancias durante la revisión.');
            }

            $locked = CalibrationDiscrepancy::lockForUpdate()->findOrFail($discrepancy->id);

            if ($locked->calibration_session_id !== $lockedSession->id) {
                throw new InvalidArgumentException('La discrepancia no pertenece a la sesión.');
            }

            if ($locked->status->isFinal()) {
                throw new InvalidArgumentException('La discrepancia ya tiene un desenlace final.');
            }

            if (trim($dto->resolution) === '' || trim($dto->justification) === '') {
                throw new InvalidArgumentException('La resolución requiere decisión y justificación.');
            }

            $status = in_array($dto->outcome, [
                CalibrationOutcome::Consensus,
                CalibrationOutcome::FacilitatorDecision,
            ], true)
                ? CalibrationDiscrepancyStatus::Resolved
                : CalibrationDiscrepancyStatus::Unresolved;

            $locked->update([
                'status' => $status,
                'resolution_type' => $dto->outcome,
                'resolution' => $dto->resolution,
                'resolution_justification' => $dto->justification,
                'resolved_by' => auth()->id(),
                'resolved_at' => now(),
                'discussion_started_at' => $locked->discussion_started_at ?? now(),
            ]);

            $entry = CalibrationDiscussionEntry::create([
                'calibration_session_id' => $lockedSession->id,
                'calibration_discrepancy_id' => $locked->id,
                'author_id' => auth()->id(),
                'entry_type' => CalibrationDiscussionEntryType::Decision,
                'body' => $dto->resolution,
                'metadata' => [
                    'outcome' => $dto->outcome->value,
                    'justification' => $dto->justification,
                    'resulting_status' => $status->value,
                ],
            ]);

            AuditLog::log($locked, 'updated');
            AuditLog::log($entry, 'created');

            return $locked->refresh()->load(['resolver', 'entries.author']);
        });
    }
}
