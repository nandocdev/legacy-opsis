<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions;

use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use DomainException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DeleteEvaluationAction
{
    /**
     * Anula y elimina lógicamente una evaluación operativa, liberando la interacción para nuevo muestreo
     * sin destruir el registro histórico.
     *
     * RN-03: No se puede anular si tiene feedback o calibración.
     */
    public function execute(string $evaluationId): bool
    {
        return DB::transaction(function () use ($evaluationId): bool {
            $evaluation = Evaluation::withTrashed()
                ->lockForUpdate()
                ->findOrFail($evaluationId);

            if ($evaluation->evaluation_purpose !== EvaluationPurpose::Operational) {
                throw new RuntimeException('Las evaluaciones de calibración no se eliminan desde el flujo ordinario.');
            }

            if ($evaluation->trashed() || $evaluation->status === EvaluationStatus::Voided) {
                throw new DomainException('La evaluación ya se encuentra anulada.');
            }

            if ($evaluation->feedbacks()->exists()) {
                throw new RuntimeException(
                    'No se puede eliminar una evaluacion que tiene feedback asociado.'
                );
            }

            if ($evaluation->calibrations()->exists()) {
                throw new RuntimeException(
                    'No se puede eliminar una evaluacion que tiene calibracion asociada.'
                );
            }

            return (bool) $evaluation->delete();
        });
    }
}
