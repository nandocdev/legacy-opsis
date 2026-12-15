<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\Actions\Sampling\ResolveSamplingStrategyAction;
use App\Modules\QualityModule\DTOs\StartEvaluationResult;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\InteractionEligibility;
use App\Modules\QualityModule\Enums\InteractionSourceType;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Exceptions\EvaluationAlreadyExistsException;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Interaction;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class StartEvaluationAction
{
    public function __construct(
        private CheckInteractionEligibilityAction $eligibility,
        private ResolveSamplingStrategyAction $resolveStrategy,
    ) {}

    public function execute(
        int $callRecordId,
        int $evaluatorId,
        ?SamplingStrategy $expectedStrategy = null,
    ): Evaluation {
        return $this->reserve($callRecordId, $evaluatorId, $expectedStrategy)->evaluation;
    }

    public function reserve(
        int $callRecordId,
        int $evaluatorId,
        ?SamplingStrategy $expectedStrategy = null,
    ): StartEvaluationResult {
        return DB::transaction(function () use ($callRecordId, $evaluatorId, $expectedStrategy) {
            $call = CallRecord::with(['queue', 'employee'])
                ->findOrFail($callRecordId);

            $check = $this->eligibility->execute($callRecordId, $evaluatorId);

            if ($check->eligibility === InteractionEligibility::Excluded) {
                throw new InvalidArgumentException('La interacción está excluida del muestreo.');
            }

            if ($check->eligibility === InteractionEligibility::NotEligible) {
                if ($check->reason === 'out_of_scope') {
                    throw new AuthorizationException('No tiene alcance sobre la interacción.');
                }

                if ($check->reason === 'queue_not_evaluable') {
                    throw new InvalidArgumentException('La cola de la interacción no es evaluable.');
                }

                if ($check->reason === 'queue_without_active_form') {
                    throw new InvalidArgumentException('La cola no tiene un formulario de calidad publicado y vigente.');
                }

                throw new InvalidArgumentException('La interacción no es elegible para evaluación.');
            }

            if (! $call->queue?->is_quality_evaluable) {
                throw new InvalidArgumentException('La cola de la interacción no es evaluable.');
            }

            $resolution = $this->resolveStrategy->execute((int) $call->queue_id);

            if ($resolution->isContradictory) {
                throw new InvalidArgumentException('La configuración de muestreo de la cola es contradictoria.');
            }

            if (! $resolution->isValid) {
                throw new InvalidArgumentException('La cola no tiene una configuración de muestreo vigente.');
            }

            if (! $resolution->isSupported) {
                throw new InvalidArgumentException(
                    "La estrategia de muestreo '{$resolution->strategy?->label()}' no está disponible.",
                );
            }

            if ($expectedStrategy !== null && $resolution->strategy !== $expectedStrategy) {
                throw new InvalidArgumentException(
                    "La cola utiliza estrategia '{$resolution->strategy?->label()}' y no admite selección '{$expectedStrategy->label()}'.",
                );
            }

            $existing = Evaluation::where('call_record_id', $call->id)
                ->where('evaluation_purpose', EvaluationPurpose::Operational->value)
                ->where('status', '!=', EvaluationStatus::Voided->value)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $ownerId = $existing->assigned_to ?? $existing->evaluator_id;

                if ($existing->status !== EvaluationStatus::Completed
                    && ($ownerId === $evaluatorId || $existing->assigned_to === null)) {
                    return new StartEvaluationResult(
                        evaluation: $existing->load(['queue', 'employee', 'formVersion']),
                        reused: true,
                    );
                }

                throw EvaluationAlreadyExistsException::forCallRecord($call->id);
            }

            if ($resolution->target !== null && $resolution->targetCount > 0) {
                $activeInPeriod = Evaluation::query()
                    ->operational()
                    ->where('queue_id', $call->queue_id)
                    ->where('status', '!=', EvaluationStatus::Voided->value)
                    ->whereBetween('dteval', [$resolution->periodStart, $resolution->periodEnd])
                    ->count();

                if ($activeInPeriod >= $resolution->targetCount) {
                    throw new InvalidArgumentException('Se alcanzó la meta de muestreo configurada para el período vigente de esta cola.');
                }
            }

            $configuration = QueueConfiguration::with('formVersion')
                ->where('queue_id', $call->queue_id)
                ->first();
            $formVersion = $configuration?->formVersion;

            if ($configuration === null || ! $configuration->isCurrentlyActive() || $formVersion === null || ! $formVersion->isAvailableForNewEvaluations()) {
                throw new InvalidArgumentException('La cola no tiene un formulario de calidad publicado y vigente.');
            }

            $formVersion->freezePartialCreditPercentage();

            $interaction = Interaction::firstOrCreate(
                ['source_type' => InteractionSourceType::Acd->value, 'call_record_id' => $call->id, 'manual_interaction_id' => null],
                [
                    'agent_employee_id' => $call->employee_id,
                    'queue_id' => $call->queue_id,
                    'call_started_at' => $call->ivr_started_at ?? now(),
                    'call_duration_seconds' => (int) ($call->talk_time ?? 0),
                    'metadata_source' => 'acd',
                    'created_by_user_id' => $evaluatorId,
                ],
            );

            try {
                $evaluation = Evaluation::create([
                    'queue_id' => $call->queue_id,
                    'call_record_id' => $call->id,
                    'interaction_id' => $interaction->id,
                    'form_version_id' => $formVersion->id,
                    'evaluation_purpose' => EvaluationPurpose::Operational,
                    'employee_id' => $call->employee_id,
                    'evaluator_id' => $evaluatorId,
                    'assigned_to' => $evaluatorId,
                    'due_at' => now()->addDays(5),
                    'dtcall' => $call->ivr_started_at?->toDateString(),
                    'tmcall' => $call->ivr_started_at?->format('H:i:s'),
                    'dteval' => now()->toDateString(),
                    'tmeval' => now()->toTimeString(),
                    'status' => EvaluationStatus::InProgress,
                    'has_redflag' => false,
                ]);
            } catch (QueryException $exception) {
                if (str_contains($exception->getMessage(), 'quality_evaluations_active_operational_call_unique')) {
                    throw EvaluationAlreadyExistsException::forCallRecord($call->id);
                }

                throw $exception;
            }

            return new StartEvaluationResult(
                evaluation: $evaluation->load(['queue', 'employee', 'formVersion']),
                reused: false,
            );
        });
    }
}
