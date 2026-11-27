<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Interactions\CheckInteractionEligibilityAction;
use App\Modules\QualityModule\Actions\Sampling\ResolveSamplingStrategyAction;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\InteractionEligibility;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Exceptions\EvaluationAlreadyExistsException;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Services\QualityAccessService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class AssignEvaluationAction
{
    public function __construct(
        private CheckInteractionEligibilityAction $eligibility,
        private ResolveSamplingStrategyAction $resolveStrategy,
        private QualityAccessService $access,
    ) {}

    public function execute(
        int $callRecordId,
        int $assigneeId,
        int $assignedByUserId,
        ?SamplingStrategy $expectedStrategy = null,
    ): Evaluation {
        return DB::transaction(function () use ($callRecordId, $assigneeId, $assignedByUserId, $expectedStrategy): Evaluation {
            $assigner = User::findOrFail($assignedByUserId);
            Gate::forUser($assigner)->authorize('create', Evaluation::class);

            if (! $assigner->hasPermissionTo('quality.evaluations.assign')) {
                throw new AuthorizationException('No tiene permiso para asignar evaluaciones.');
            }

            $assignee = User::findOrFail($assigneeId);

            if (! $assignee->hasPermissionTo('quality.evaluations.evaluate')) {
                throw new InvalidArgumentException('El usuario destinatario no tiene permiso para evaluar.');
            }

            $call = CallRecord::with(['queue', 'employee'])->findOrFail($callRecordId);

            if (! $this->userHasScopeOverEmployee($assigner, $call->employee)) {
                throw new AuthorizationException('No tiene alcance sobre la interacción para asignarla.');
            }

            $check = $this->eligibility->execute($callRecordId, $assigneeId);

            if ($check->eligibility === InteractionEligibility::Excluded) {
                throw new InvalidArgumentException('La interacción está excluida del muestreo.');
            }

            if ($check->eligibility === InteractionEligibility::NotEligible) {
                if ($check->reason === 'out_of_scope') {
                    throw new AuthorizationException('El evaluador destinatario no tiene alcance sobre la interacción.');
                }

                throw new InvalidArgumentException('La interacción no es elegible para asignación.');
            }

            if (in_array($check->eligibility, [
                InteractionEligibility::AlreadySelected,
                InteractionEligibility::InProgress,
                InteractionEligibility::Evaluated,
            ], true)) {
                throw EvaluationAlreadyExistsException::forCallRecord($call->id);
            }

            $resolution = $this->resolveStrategy->execute((int) $call->queue_id);

            if ($resolution->isContradictory || ! $resolution->isValid || ! $resolution->isSupported) {
                throw new InvalidArgumentException('La configuración o estrategia de muestreo de la cola no permite asignación.');
            }

            if ($expectedStrategy !== null && $resolution->strategy !== $expectedStrategy) {
                throw new InvalidArgumentException('La estrategia de la cola no coincide con la esperada.');
            }

            $existing = Evaluation::where('call_record_id', $call->id)
                ->where('evaluation_purpose', EvaluationPurpose::Operational->value)
                ->where('status', '!=', EvaluationStatus::Voided->value)
                ->lockForUpdate()
                ->exists();

            if ($existing) {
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

            $configuration = QueueConfiguration::with('formVersion')->where('queue_id', $call->queue_id)->first();
            $formVersion = $configuration?->formVersion;

            if ($configuration === null || ! $configuration->isCurrentlyActive() || $formVersion === null || ! $formVersion->isAvailableForNewEvaluations()) {
                throw new InvalidArgumentException('La cola no tiene un formulario de calidad publicado y vigente.');
            }

            $formVersion->freezePartialCreditPercentage();

            try {
                $evaluation = Evaluation::create([
                    'queue_id' => $call->queue_id,
                    'call_record_id' => $call->id,
                    'form_version_id' => $formVersion->id,
                    'evaluation_purpose' => EvaluationPurpose::Operational,
                    'employee_id' => $call->employee_id,
                    'evaluator_id' => $assignedByUserId,
                    'assigned_to' => $assigneeId,
                    'due_at' => now()->addDays(5),
                    'dtcall' => $call->ivr_started_at?->toDateString(),
                    'tmcall' => $call->ivr_started_at?->format('H:i:s'),
                    'dteval' => now()->toDateString(),
                    'tmeval' => now()->toTimeString(),
                    'status' => EvaluationStatus::Pending,
                    'has_redflag' => false,
                ]);
            } catch (QueryException $exception) {
                if (str_contains($exception->getMessage(), 'quality_evaluations_active_operational_call_unique')) {
                    throw EvaluationAlreadyExistsException::forCallRecord($call->id);
                }

                throw $exception;
            }

            AuditLog::log($evaluation, 'assigned');

            return $evaluation->load(['queue', 'employee', 'formVersion', 'assignedTo']);
        });
    }

    private function userHasScopeOverEmployee(User $user, ?Employee $employee): bool
    {
        if ($this->access->hasGlobalScope($user)) {
            return true;
        }

        $hasLinkage = $this->access->teamIdsFor($user)->isNotEmpty()
            || Employee::where('user_id', $user->id)->exists();

        if (! $hasLinkage) {
            return true;
        }

        return $this->access->canAccessEmployee($user, $employee);
    }
}
