<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\Actions\Sampling\ResolveSamplingStrategyAction;
use App\Modules\QualityModule\DTOs\StartEvaluationResult;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Exceptions\EvaluationAlreadyExistsException;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Interaction;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class StartManualEvaluationAction
{
    public function __construct(
        private CheckInteractionEligibilityAction $eligibility,
        private ResolveSamplingStrategyAction $resolveStrategy,
    ) {}

    public function execute(
        Interaction $interaction,
        int $evaluatorId,
    ): Evaluation {
        return $this->reserve($interaction, $evaluatorId)->evaluation;
    }

    public function reserve(Interaction $interaction, int $evaluatorId): StartEvaluationResult
    {
        return DB::transaction(function () use ($interaction, $evaluatorId) {
            $interaction->loadMissing(['queue', 'agent']);

            if ($interaction->source_type->value === 'acd') {
                throw new InvalidArgumentException('Use la reserva ACD para interacciones automáticas.');
            }

            $call = $interaction->call_record_id !== null
                ? CallRecord::with(['queue', 'employee'])->findOrFail($interaction->call_record_id)
                : null;

            if ($call !== null) {
                $check = $this->eligibility->execute($call->id, $evaluatorId);
                if ($check->eligibility->value === 'excluded') {
                    throw new InvalidArgumentException('La interacción está excluida del muestreo.');
                }
                if ($check->eligibility->value === 'not_eligible') {
                    throw new AuthorizationException('No tiene alcance sobre la interacción.');
                }
            }

            $resolution = $this->resolveStrategy->execute((int) $interaction->queue_id);
            if (! $resolution->isValid || ! $resolution->isSupported) {
                throw new InvalidArgumentException('La cola no tiene una configuración de muestreo vigente.');
            }
            if ($resolution->isContradictory) {
                throw new InvalidArgumentException('La configuración de muestreo de la cola es contradictoria.');
            }

            $existing = Evaluation::where('interaction_id', $interaction->id)
                ->where('evaluation_purpose', EvaluationPurpose::Operational->value)
                ->where('status', '!=', EvaluationStatus::Voided->value)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return new StartEvaluationResult(evaluation: $existing->load(['queue', 'employee', 'formVersion']), reused: true);
            }

            $configuration = QueueConfiguration::with('formVersion')
                ->where('queue_id', $interaction->queue_id)
                ->first();
            $formVersion = $configuration?->formVersion;

            if ($configuration === null || ! $configuration->isCurrentlyActive() || $formVersion === null || ! $formVersion->isAvailableForNewEvaluations()) {
                throw new InvalidArgumentException('La cola no tiene un formulario de calidad publicado y vigente.');
            }

            $formVersion->freezePartialCreditPercentage();

            try {
                $evaluation = Evaluation::create([
                    'queue_id' => $interaction->queue_id,
                    'call_record_id' => $interaction->call_record_id,
                    'interaction_id' => $interaction->id,
                    'form_version_id' => $formVersion->id,
                    'evaluation_purpose' => EvaluationPurpose::Operational,
                    'employee_id' => $interaction->agent_employee_id,
                    'evaluator_id' => $evaluatorId,
                    'assigned_to' => $evaluatorId,
                    'due_at' => now()->addDays(5),
                    'dtcall' => $interaction->call_started_at?->toDateString(),
                    'tmcall' => $interaction->call_started_at?->format('H:i:s'),
                    'dteval' => now()->toDateString(),
                    'tmeval' => now()->toTimeString(),
                    'status' => EvaluationStatus::InProgress,
                    'has_redflag' => false,
                ]);
            } catch (QueryException $exception) {
                throw EvaluationAlreadyExistsException::forCallRecord((int) ($interaction->call_record_id ?? 0));
            }

            return new StartEvaluationResult(
                evaluation: $evaluation->load(['queue', 'employee', 'formVersion']),
                reused: false,
            );
        });
    }
}
