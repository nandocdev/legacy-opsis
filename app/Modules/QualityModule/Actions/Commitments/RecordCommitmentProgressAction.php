<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Commitments;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Modules\QualityModule\Models\CoachingCommitment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RecordCommitmentProgressAction
{
    public function execute(
        CoachingCommitment $commitment,
        int $userId,
        string $progress,
        ?string $evidence = null,
        ?CommitmentStatus $newStatus = null,
    ): CoachingCommitment {
        return DB::transaction(function () use ($commitment, $userId, $progress, $evidence, $newStatus) {
            $locked = CoachingCommitment::with('session')->lockForUpdate()->findOrFail($commitment->id);

            if ($locked->session !== null && ! $locked->session->status->isOpen()) {
                throw new InvalidArgumentException('No se puede registrar progreso en una sesión de coaching cerrada o cancelada.');
            }

            if ($locked->status->isOpen() === false) {
                throw new InvalidArgumentException('El compromiso ya está cerrado.');
            }

            if ($newStatus !== null) {
                if (! $locked->status->canTransitionTo($newStatus)) {
                    throw new InvalidArgumentException('Transición de estado no permitida.');
                }

                if ($newStatus === CommitmentStatus::Completed && blank($evidence)) {
                    throw new InvalidArgumentException('Debe registrar evidencia para completar el compromiso.');
                }
            }

            $previous = $locked->status;

            $locked->progressEntries()->create([
                'user_id' => $userId,
                'previous_status' => $previous,
                'new_status' => $newStatus ?? $previous,
                'progress' => $progress,
                'evidence' => $evidence,
            ]);

            if ($newStatus !== null) {
                $locked->update([
                    'status' => $newStatus,
                    'completed_at' => $newStatus === CommitmentStatus::Completed ? now() : $locked->completed_at,
                    'completion_evidence' => $evidence ?? $locked->completion_evidence,
                ]);
            }

            AuditLog::log($locked, 'progress_recorded');

            return $locked->refresh();
        });
    }
}
