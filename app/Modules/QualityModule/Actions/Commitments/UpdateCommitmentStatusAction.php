<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Commitments;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Modules\QualityModule\Models\CoachingCommitment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpdateCommitmentStatusAction
{
    public function execute(
        CoachingCommitment $commitment,
        CommitmentStatus $status,
        int $userId,
        ?string $progress = null,
        ?string $evidence = null,
    ): CoachingCommitment {
        return DB::transaction(function () use ($commitment, $status, $userId, $progress, $evidence) {
            $locked = CoachingCommitment::with('session')->lockForUpdate()->findOrFail($commitment->id);

            if ($locked->session !== null && ! $locked->session->status->isOpen()) {
                throw new InvalidArgumentException('No se puede modificar un compromiso de una sesión cerrada o cancelada.');
            }

            return $this->applyStatus($locked, $status, $userId, $progress, $evidence);
        });
    }

    private function applyStatus(
        CoachingCommitment $commitment,
        CommitmentStatus $status,
        int $userId,
        ?string $progress,
        ?string $evidence,
    ): CoachingCommitment {
        if (! $commitment->status->canTransitionTo($status)) {
            throw new InvalidArgumentException(
                "No se puede pasar de {$commitment->status->label()} a {$status->label()}.",
            );
        }

        if ($status === CommitmentStatus::Completed && blank($evidence) && blank($commitment->completion_evidence)) {
            throw new InvalidArgumentException('Debe registrar evidencia para marcar el compromiso como cumplido.');
        }

        $previous = $commitment->status;

        $commitment->update([
            'status' => $status,
            'completed_at' => $status === CommitmentStatus::Completed ? now() : $commitment->completed_at,
            'completion_evidence' => $evidence ?? $commitment->completion_evidence,
        ]);

        $commitment->progressEntries()->create([
            'user_id' => $userId,
            'previous_status' => $previous,
            'new_status' => $status,
            'progress' => $progress ?? "Cambio de estado a {$status->label()}.",
            'evidence' => $evidence,
        ]);

        AuditLog::log($commitment, 'status_changed');

        return $commitment->refresh();
    }
}
