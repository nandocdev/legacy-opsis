<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Exceptions\EvaluationAlreadyExistsException;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class StartEvaluationAction
{
    public function execute(int $callRecordId, int $evaluatorId): Evaluation
    {
        return DB::transaction(function () use ($callRecordId, $evaluatorId) {
            $call = CallRecord::with(['queue', 'employee'])
                ->findOrFail($callRecordId);

            $configuration = QueueConfiguration::with('formVersion')
                ->where('queue_id', $call->queue_id)
                ->first();
            $formVersion = $configuration?->formVersion;

            if (! $call->queue?->is_quality_evaluable) {
                throw new InvalidArgumentException('La cola de la interacción no es evaluable.');
            }

            if ($configuration === null || ! $configuration->isCurrentlyActive() || $formVersion === null || ! $formVersion->isPublished()) {
                throw new InvalidArgumentException('La cola no tiene un formulario de calidad publicado y vigente.');
            }

            $existing = Evaluation::where('call_record_id', $call->id)
                ->where('evaluation_purpose', EvaluationPurpose::Operational->value)
                ->where('status', '!=', EvaluationStatus::Voided->value)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if (in_array($existing->assigned_to, [$evaluatorId, null], true)
                    || $existing->evaluator_id === $evaluatorId) {
                    return $existing->load(['queue', 'employee', 'formVersion']);
                }

                throw EvaluationAlreadyExistsException::forCallRecord($call->id);
            }

            $evaluation = Evaluation::create([
                'queue_id' => $call->queue_id,
                'call_record_id' => $call->id,
                'form_version_id' => $formVersion->id,
                'evaluation_purpose' => EvaluationPurpose::Operational,
                'employee_id' => $call->employee_id,
                'evaluator_id' => $evaluatorId,
                'assigned_to' => $evaluatorId,
                'dtcall' => $call->ivr_started_at?->toDateString(),
                'tmcall' => $call->ivr_started_at?->format('H:i:s'),
                'dteval' => now()->toDateString(),
                'tmeval' => now()->toTimeString(),
                'status' => EvaluationStatus::InProgress,
                'has_redflag' => false,
            ]);

            return $evaluation->load(['queue', 'employee', 'formVersion']);
        });
    }
}
