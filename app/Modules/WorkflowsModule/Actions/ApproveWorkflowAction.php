<?php

declare(strict_types=1);

namespace App\Modules\WorkflowsModule\Actions;

use App\Modules\WorkflowsModule\Enums\WorkflowStatus;
use App\Modules\WorkflowsModule\Events\WorkflowApproved;
use App\Modules\WorkflowsModule\Models\WorkflowRequest;
use Illuminate\Support\Facades\DB;

class ApproveWorkflowAction
{
    public function execute(WorkflowRequest $workflow, int $approverId, ?string $comment = null): WorkflowRequest
    {
        $result = DB::transaction(function () use ($workflow, $approverId, $comment): array {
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
                'status' => 'approved',
                'comment' => $comment,
                'decided_at' => now(),
            ]);

            $pendingSteps = $lockedWorkflow->approvals()
                ->where('status', 'pending')
                ->exists();

            $completed = false;

            if (! $pendingSteps) {
                $lockedWorkflow->update(['status' => WorkflowStatus::Approved->value]);
                $completed = true;
            }

            return [$lockedWorkflow->fresh(['approvals']), $completed];
        });

        [$freshWorkflow, $completed] = $result;

        if ($completed) {
            event(new WorkflowApproved($freshWorkflow));
        }

        return $freshWorkflow;
    }
}
