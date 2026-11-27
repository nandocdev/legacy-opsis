<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationType;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Services\QualityAccessService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpdateCalibrationSessionAction
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    /**
     * @param  array{title?: string, description?: string|null, objective?: string|null, type?: string|CalibrationType, score_threshold?: int, facilitator_id?: int}  $data
     */
    public function execute(CalibrationSession $session, array $data): CalibrationSession
    {
        return DB::transaction(function () use ($session, $data) {
            $locked = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if (! $locked->status->isEditable()) {
                throw new InvalidArgumentException('Solo una calibración en borrador o programada puede editarse.');
            }

            if (isset($data['facilitator_id'])) {
                $facilitator = User::find($data['facilitator_id']);

                if ($facilitator === null || ! $facilitator->hasPermissionTo('quality.calibrations.manage')) {
                    throw new InvalidArgumentException('El facilitador no tiene permisos para gestionar calibraciones.');
                }

                $sourceEvaluation = $locked->sourceEvaluation()->first();

                if ($sourceEvaluation !== null
                    && ! $this->access->hasGlobalScope($facilitator)
                    && ! $this->access->canAccessEvaluation($facilitator, $sourceEvaluation)) {
                    throw new InvalidArgumentException('El facilitador no tiene acceso a la evaluación de origen.');
                }
            }

            $type = $data['type'] ?? $locked->type;
            $type = $type instanceof CalibrationType ? $type : CalibrationType::from((string) $type);

            $locked->update([
                'title' => $data['title'] ?? $locked->title,
                'description' => $data['description'] ?? $locked->description,
                'objective' => $data['objective'] ?? $locked->objective,
                'type' => $type,
                'score_threshold' => $data['score_threshold'] ?? $locked->score_threshold,
                'facilitator_id' => $data['facilitator_id'] ?? $locked->facilitator_id,
            ]);

            AuditLog::log($locked, 'updated');

            return $locked->refresh();
        });
    }
}
