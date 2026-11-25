<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions;

use App\Modules\QualityModule\DTOs\CreateCalibrationDTO;
use App\Modules\QualityModule\Enums\CalibrationStatus;
use App\Modules\QualityModule\Events\CalibrationCreated;
use App\Modules\QualityModule\Models\CalibrationLog;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\DB;

final class StoreCalibrationAction
{
    public function execute(CreateCalibrationDTO $dto): CalibrationLog
    {
        return DB::transaction(function () use ($dto) {
            $evaluation = Evaluation::findOrFail($dto->evaluation_id);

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

            CalibrationCreated::dispatch($calibration);

            return $calibration;
        });
    }
}
