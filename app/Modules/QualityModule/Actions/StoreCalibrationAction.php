<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\CreateCalibrationDTO;
use App\Modules\QualityModule\Enums\CalibrationStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Events\CalibrationCreated;
use App\Modules\QualityModule\Models\CalibrationLog;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class StoreCalibrationAction
{
    public function execute(CreateCalibrationDTO $dto): CalibrationLog
    {
        return DB::transaction(function () use ($dto) {
            $actor = $this->resolveActor($dto->created_by);

            $evaluation = Evaluation::query()
                ->visibleTo($actor)
                ->findOrFail($dto->evaluation_id);

            Gate::forUser($actor)->authorize('create', [CalibrationLog::class, $evaluation]);

            if ($evaluation->evaluation_purpose !== EvaluationPurpose::Operational) {
                throw new \InvalidArgumentException('El ajuste legado solo aplica a evaluaciones operativas.');
            }

            $calibration = CalibrationLog::create([
                'evaluation_id' => $dto->evaluation_id,
                'score_anterior' => $evaluation->score,
                'score_nuevo' => $dto->score_nuevo,
                'obs' => $dto->obs,
                'created_by' => $dto->created_by,
            ]);

            // La calibración registra el consenso sin sobrescribir la evaluación
            // original. El score original permanece intacto para auditoría.
            $evaluation->update([
                'calibration_status' => CalibrationStatus::Agreed,
            ]);

            DB::afterCommit(static fn () => CalibrationCreated::dispatch($calibration));

            return $calibration;
        });
    }

    private function resolveActor(int $userId): User
    {
        $actor = auth()->user();

        if ($actor !== null && (int) $actor->id !== $userId) {
            throw new AuthorizationException('El creador no coincide con el usuario autenticado.');
        }

        return $actor ?? User::findOrFail($userId);
    }
}
