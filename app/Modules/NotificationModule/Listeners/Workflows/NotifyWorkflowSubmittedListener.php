<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Listeners\Workflows;

use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RecipientReferences;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\DTOs\RegisterNotificationResult;
use App\Modules\WorkflowsModule\Events\WorkflowSubmitted;
use App\Modules\WorkflowsModule\Models\WorkflowRequest;
use App\Shared\Enums\NotificationType;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

// NTF-027: Adaptador WorkflowSubmitted → NotificationModule.
// Destinatarios: aprobadores pendientes del nivel actual (mínimo step_order pendiente),
// regla real del flujo de Workflows. No notifica al solicitante como aprobador.
class NotifyWorkflowSubmittedListener implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(
        private readonly RegisterNotificationAction $register,
    ) {}

    public function handle(WorkflowSubmitted $event): RegisterNotificationResult
    {
        $workflow = WorkflowRequest::query()
            ->with(['requester', 'approvals'])
            ->findOrFail($event->workflow->id ?? null);

        $approverIds = $this->currentApproverIds($workflow);

        if ($approverIds === []) {
            Log::warning('NotifyWorkflowSubmitted: solicitud sin aprobadores pendientes resolubles.', [
                'workflow_id' => $workflow->id,
            ]);
        }

        return $this->register->execute(RegisterNotificationRequest::fromArray([
            'type' => NotificationType::WorkflowSubmitted->value,
            'source_module' => 'workflows',
            'event_type' => 'WorkflowSubmitted',
            'event_key' => "workflow-submitted:{$workflow->id}",
            'event_id' => (string) $workflow->id,
            'references' => new RecipientReferences(userIds: $approverIds),
            'channels' => ['webex'],
            'context' => [
                'workflow_request_id' => $workflow->id,
                'workflow_type' => $workflow->type,
                'requester_id' => $workflow->requester_id,
                'requester_name' => $workflow->requester?->name,
                'status' => $workflow->status,
                'submitted_at' => $workflow->created_at?->toIso8601String(),
                'action_url' => route('workflows.pending'),
            ],
            'severity' => 'info',
            'occurred_at' => $workflow->created_at?->toIso8601String(),
        ]));
    }

    /**
     * @return array<int>
     */
    private function currentApproverIds(WorkflowRequest $workflow): array
    {
        $pending = $workflow->approvals
            ->where('status', 'pending')
            ->sortBy('step_order')
            ->values();

        if ($pending->isEmpty()) {
            return [];
        }

        $currentStep = (int) $pending->first()->step_order;

        return $pending
            ->where('step_order', $currentStep)
            ->pluck('approver_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
