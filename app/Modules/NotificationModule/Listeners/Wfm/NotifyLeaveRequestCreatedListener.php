<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Listeners\Wfm;

use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RecipientReferences;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\DTOs\RegisterNotificationResult;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Shared\Enums\NotificationType;
use App\Modules\WfmModule\Events\LeaveRequestCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

// NTF-020: Adaptador LeaveRequestCreated → NotificationModule. Reutiliza la regla
// efectiva de WFM (manager del empleado, si no supervisor del equipo) y delega
// resolución (RecipientResolver) y registro (RegisterNotificationAction).
// Encolado con afterCommit: nunca se procesa una solicitud revertida.
class NotifyLeaveRequestCreatedListener implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(
        private readonly RegisterNotificationAction $register,
    ) {}

    public function handle(LeaveRequestCreated $event): RegisterNotificationResult
    {
        $leave = LeaveRequest::query()
            ->with(['employee.manager', 'employee.team'])
            ->findOrFail($event->leaveRequest->id ?? null);

        $employee = $leave->employee;

        if ($employee === null) {
            Log::warning('NotifyLeaveRequestCreated: solicitud sin empleado.', ['leave_id' => $leave->id]);

            $references = new RecipientReferences;
        } elseif ($employee->manager !== null) {
            $references = new RecipientReferences(employeeIds: [$employee->manager->id]);
        } elseif ($employee->team_id !== null) {
            $references = new RecipientReferences(teamIds: [$employee->team_id]);
        } else {
            Log::warning('NotifyLeaveRequestCreated: sin responsable identificable.', [
                'leave_id' => $leave->id,
                'employee_id' => $employee->id,
            ]);

            $references = new RecipientReferences;
        }

        $employeeName = $employee !== null ? trim("{$employee->first_name} {$employee->last_name}") : '—';

        return $this->register->execute(RegisterNotificationRequest::fromArray([
            'type' => NotificationType::LeaveRequestCreated->value,
            'source_module' => 'wfm',
            'event_type' => 'LeaveRequestCreated',
            'event_key' => "leave-request-created:{$leave->id}",
            'event_id' => (string) $leave->id,
            'references' => $references,
            'channels' => ['webex'],
            'context' => [
                'leave_request_id' => $leave->id,
                'employee_name' => $employeeName,
                'leave_type' => $leave->type,
                'start_time' => $leave->start_time?->toIso8601String(),
                'end_time' => $leave->end_time?->toIso8601String(),
                'status' => $leave->status,
                'action_url' => route('schedules.leave-history'),
            ],
            'severity' => 'info',
            'occurred_at' => $leave->created_at?->toIso8601String(),
        ]));
    }
}
