<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\DTOs\InteractionEligibilityResult;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\InteractionEligibility;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
use App\Modules\QualityModule\Services\QualityAccessService;

final class CheckInteractionEligibilityAction
{
    public function __construct(private QualityAccessService $access) {}

    public function execute(int $callRecordId, int|string|null $viewerId = null): InteractionEligibilityResult
    {
        $call = CallRecord::with(['queue', 'employee'])->find($callRecordId);

        if ($call === null) {
            return new InteractionEligibilityResult(InteractionEligibility::NotEligible, 'interaction_not_found', $callRecordId);
        }

        if (! $call->queue || ! $call->queue->is_quality_evaluable) {
            return new InteractionEligibilityResult(InteractionEligibility::NotEligible, 'queue_not_evaluable', $call->id);
        }

        if ($call->employee_id === null || $call->ivr_ended_at === null) {
            return new InteractionEligibilityResult(InteractionEligibility::NotEligible, 'interaction_not_closed', $call->id);
        }

        if ($call->status !== 'closed' || $call->closed_at === null) {
            return new InteractionEligibilityResult(InteractionEligibility::NotEligible, 'interaction_not_closed', $call->id);
        }

        $configuration = QueueConfiguration::with('formVersion')
            ->where('queue_id', $call->queue_id)
            ->first();

        $formVersion = $configuration?->formVersion;

        if ($configuration === null || ! $configuration->isCurrentlyActive() || $formVersion === null || ! $formVersion->isAvailableForNewEvaluations()) {
            return new InteractionEligibilityResult(InteractionEligibility::NotEligible, 'queue_without_active_form', $call->id);
        }

        if ($this->matchesExclusions($call, (int) $call->queue_id)) {
            return new InteractionEligibilityResult(InteractionEligibility::Excluded, 'excluded_by_sampling_target', $call->id);
        }

        $existing = Evaluation::where('call_record_id', $call->id)
            ->where('evaluation_purpose', EvaluationPurpose::Operational->value)
            ->where('status', '!=', EvaluationStatus::Voided->value)
            ->orderByDesc('created_at')
            ->first();

        if ($existing !== null) {
            $status = $existing->status instanceof EvaluationStatus
                ? $existing->status
                : EvaluationStatus::tryFrom((string) $existing->status);

            $mapped = match ($status) {
                EvaluationStatus::Completed => InteractionEligibility::Evaluated,
                EvaluationStatus::InProgress => InteractionEligibility::InProgress,
                EvaluationStatus::Pending => InteractionEligibility::AlreadySelected,
                default => InteractionEligibility::AlreadySelected,
            };

            $reason = match ($mapped) {
                InteractionEligibility::Evaluated => 'already_evaluated',
                InteractionEligibility::InProgress => 'evaluation_in_progress',
                default => 'already_selected',
            };

            return new InteractionEligibilityResult($mapped, $reason, $call->id, (string) $existing->id);
        }

        if ($viewerId !== null && ! $this->viewerCanAccess($viewerId, $call->employee)) {
            return new InteractionEligibilityResult(InteractionEligibility::NotEligible, 'out_of_scope', $call->id);
        }

        return new InteractionEligibilityResult(InteractionEligibility::Eligible, 'eligible', $call->id);
    }

    private function matchesExclusions(CallRecord $call, int $queueId): bool
    {
        $targets = SamplingTarget::where('queue_id', $queueId)
            ->where('is_active', true)
            ->whereNotNull('exclusions')
            ->get(['exclusions']);

        foreach ($targets as $target) {
            $exclusions = $target->exclusions;

            if (! is_array($exclusions) || $exclusions === []) {
                continue;
            }

            if ($this->matchesExclusionEntry($call, $exclusions)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string,mixed>|array<int,mixed>  $exclusions
     */
    private function matchesExclusionEntry(CallRecord $call, array $exclusions): bool
    {
        $isAssoc = array_keys($exclusions) !== range(0, count($exclusions) - 1);

        if ($isAssoc) {
            $employeeIds = $exclusions['employee_ids'] ?? null;
            if (is_array($employeeIds) && in_array($call->employee_id, array_map('intval', $employeeIds), true)) {
                return true;
            }

            $subtypeIds = $exclusions['case_subtype_ids'] ?? null;
            if (is_array($subtypeIds) && $call->case_subtype_id !== null && in_array((int) $call->case_subtype_id, array_map('intval', $subtypeIds), true)) {
                return true;
            }

            $phones = $exclusions['phones'] ?? null;
            if (is_array($phones) && $call->phone_number !== null) {
                foreach ($phones as $phone) {
                    $fragment = trim((string) $phone);
                    if ($fragment !== '' && str_contains((string) $call->phone_number, $fragment)) {
                        return true;
                    }
                }
            }

            return false;
        }

        if ($call->phone_number === null) {
            return false;
        }

        foreach ($exclusions as $entry) {
            $fragment = trim((string) $entry);
            if ($fragment !== '' && str_contains((string) $call->phone_number, $fragment)) {
                return true;
            }
        }

        return false;
    }

    private function viewerCanAccess(int|string $viewerId, mixed $employee): bool
    {
        $user = User::find($viewerId);

        if ($user === null) {
            return false;
        }

        if ($this->access->hasGlobalScope($user)) {
            return true;
        }

        if ($employee !== null && $this->access->canAccessEmployee($user, $employee)) {
            return true;
        }

        $hasLinkage = $this->access->teamIdsFor($user)->isNotEmpty()
            || Employee::where('user_id', $user->id)->exists();

        if (! $hasLinkage) {
            return true;
        }

        return false;
    }
}
