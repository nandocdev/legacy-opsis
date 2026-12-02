<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\Listeners\Workflows\NotifyWorkflowSubmittedListener;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\WorkflowsModule\Events\WorkflowSubmitted;
use App\Modules\WorkflowsModule\Models\WorkflowApproval;
use App\Modules\WorkflowsModule\Models\WorkflowRequest;
use App\Shared\Enums\NotificationType;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;

function makeWorkflow(array $approverIds = [], int $requesterId = 1): WorkflowRequest
{
    $workflow = WorkflowRequest::create([
        'requestable_type' => 'test',
        'requestable_id' => 1,
        'requester_id' => $requesterId,
        'type' => 'leave_request',
        'status' => 'pending',
        'data' => [],
        'reason' => 'Test',
    ]);

    foreach ($approverIds as $order => $approverId) {
        WorkflowApproval::create([
            'workflow_request_id' => $workflow->id,
            'approver_id' => $approverId,
            'step_order' => $order + 1,
            'status' => 'pending',
        ]);
    }

    return $workflow->fresh(['requester', 'approvals']);
}

function runWorkflowSubmitted(WorkflowRequest $workflow): void
{
    (new NotifyWorkflowSubmittedListener(app(RegisterNotificationAction::class)))
        ->handle(new WorkflowSubmitted($workflow));
}

it('NTF-027: notifica a aprobadores del nivel actual', function () {
    $requester = User::factory()->create();
    $approver1 = User::factory()->create();
    $approver2 = User::factory()->create();

    $workflow = makeWorkflow([$approver1->id, $approver2->id], $requester->id);

    runWorkflowSubmitted($workflow);

    $log = NotificationLog::firstOrFail();
    $ids = NotificationLogRecipient::pluck('user_id')->all();

    expect($log->type)->toBe(NotificationType::WorkflowSubmitted)
        ->and($log->event_key)->toBe("workflow-submitted:{$workflow->id}")
        ->and($ids)->toContain($approver1->id)
        ->and($ids)->not->toContain($requester->id);
});

it('NTF-027: solo notifica nivel mínimo pendiente, no todos los niveles', function () {
    $requester = User::factory()->create();
    $level1 = User::factory()->create();
    $level2 = User::factory()->create();

    $workflow = WorkflowRequest::create([
        'requestable_type' => 'test', 'requestable_id' => 1,
        'requester_id' => $requester->id, 'type' => 'leave_request',
        'status' => 'pending', 'data' => [],
    ]);
    WorkflowApproval::create(['workflow_request_id' => $workflow->id, 'approver_id' => $level1->id, 'step_order' => 1, 'status' => 'pending']);
    WorkflowApproval::create(['workflow_request_id' => $workflow->id, 'approver_id' => $level2->id, 'step_order' => 2, 'status' => 'pending']);
    $workflow = $workflow->fresh(['requester', 'approvals']);

    runWorkflowSubmitted($workflow);

    $ids = NotificationLogRecipient::pluck('user_id')->all();
    expect($ids)->toContain($level1->id)->and($ids)->not->toContain($level2->id);
});

it('NTF-027: sin aprobadores resolubles registra log sin destinatarios', function () {
    $requester = User::factory()->create();
    $workflow = makeWorkflow([], $requester->id);

    runWorkflowSubmitted($workflow);

    expect(NotificationLog::count())->toBe(1)
        ->and(NotificationLogRecipient::count())->toBe(0);
});

it('NTF-027: es idempotente', function () {
    $requester = User::factory()->create();
    $approver = User::factory()->create();
    $workflow = makeWorkflow([$approver->id], $requester->id);

    runWorkflowSubmitted($workflow);
    expect(fn () => runWorkflowSubmitted($workflow))->toThrow(QueryException::class);
    expect(NotificationLog::count())->toBe(1);
});

it('NTF-027: listener es afterCommit y ShouldQueue', function () {
    $listener = app(NotifyWorkflowSubmittedListener::class);
    expect($listener)->toBeInstanceOf(ShouldQueue::class)->and($listener->afterCommit)->toBeTrue();
});
