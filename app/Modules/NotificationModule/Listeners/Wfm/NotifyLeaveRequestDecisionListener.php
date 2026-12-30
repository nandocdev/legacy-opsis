<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Listeners\Wfm;

use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RecipientReferences;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\DTOs\RegisterNotificationResult;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Shared\Enums\NotificationType;
use App\Modules\WfmModule\Events\LeaveRequestDecision;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

// NTF-021: Adaptador LeaveRequestDecision → NotificationModule.
// Destinatario: empleado propietario de la solicitud (regla real del flujo WFM).
class NotifyLeaveRequestDecisionListener implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(
        private readonly RegisterNotificationAction $register,
    ) {}

    public function handle(LeaveRequestDecision $event): RegisterNotificationResult
    {
        $leave = LeaveRequest::query()
            ->with(['employee'])
            ->findOrFail($event->leaveRequest->id ?? null);

        $employee = $leave->employee;

        if ($employee === null) {
            Log::warning('NotifyLeaveRequestDecision: solicitud sin empleado.', [
                'leave_id' => $leave->id,
                'status' => $event->status,
            ]);

            $references = new RecipientReferences;
        } else {
            $references = new RecipientReferences(employeeIds: [$employee->id]);
        }

        $employeeName = $employee !== null ? trim("{$employee->first_name} {$employee->last_name}") : '—';

        return $this->register->execute(RegisterNotificationRequest::fromArray([
            'type' => NotificationType::LeaveRequestDecision->value,
            'source_module' => 'wfm',
            'event_type' => 'LeaveRequestDecision',
            'event_key' => "leave-request-decision:{$leave->id}:{$event->status}",
            'event_id' => (string) $leave->id,
            'references' => $references,
            'channels' => ['webex'],
            'context' => [
                'leave_request_id' => $leave->id,
                'employee_name' => $employeeName,
                'leave_type' => $leave->type,
                'start_time' => $leave->start_time?->toIso8601String(),
                'end_time' => $leave->end_time?->toIso8601String(),
                'status' => $event->status,
                'decision_reason' => $event->reason,
                'decided_by_user_id' => $event->decidedByUserId,
                'action_url' => route('schedules.leave-history'),
            ],
            'severity' => $event->status === 'approved' ? 'info' : 'warning',
            'occurred_at' => now()->toIso8601String(),
        ]));
    }
}
