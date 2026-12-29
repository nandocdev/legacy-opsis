<?php

declare(strict_types=1);

namespace App\Modules\WorkflowsModule\Actions;

use App\Modules\WorkflowsModule\Enums\WorkflowStatus;
use App\Modules\WorkflowsModule\Events\WorkflowRejected;
use App\Modules\WorkflowsModule\Models\WorkflowRequest;
use Illuminate\Support\Facades\DB;

class RejectWorkflowAction
{
    public function execute(WorkflowRequest $workflow, int $approverId, string $comment): WorkflowRequest
    {
        $rejectedWorkflow = DB::transaction(function () use ($workflow, $approverId, $comment): WorkflowRequest {
            $lockedWorkflow = WorkflowRequest::query()
                ->whereKey($workflow->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedWorkflow->status !== WorkflowStatus::Pending->value) {
                throw new \RuntimeException('El flujo de aprobación no está pendiente.');
            }

            $approval = $lockedWorkflow->approvals()
                ->where('approver_id', $approverId)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->firstOrFail();

            $approval->update([
                'status' => 'rejected',
                'comment' => $comment,
                'decided_at' => now(),
            ]);

            $lockedWorkflow->update(['status' => WorkflowStatus::Rejected->value]);

            return $lockedWorkflow->fresh(['approvals']);
        });

        event(new WorkflowRejected($rejectedWorkflow));

        return $rejectedWorkflow;
    }
}
