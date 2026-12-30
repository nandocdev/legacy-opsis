<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Listeners\Operations;

use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RecipientReferences;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\DTOs\RegisterNotificationResult;
use App\Modules\OperationsModule\Models\AttendanceIncident;
use App\Shared\Enums\NotificationType;
use App\Modules\OperationsModule\Events\AttendanceIncidentRegistered;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

// NTF-025: Adaptador AttendanceIncidentRegistered → NotificationModule.
// Destinatario: empleado afectado (regla real verificada en SendAttendanceIncidentNotification).
class NotifyAttendanceIncidentListener implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(
        private readonly RegisterNotificationAction $register,
    ) {}

    public function handle(AttendanceIncidentRegistered $event): RegisterNotificationResult
    {
        $incident = AttendanceIncident::query()
            ->with(['employee', 'type'])
            ->findOrFail($event->incident->id ?? null);

        $employee = $incident->employee;

        if ($employee === null) {
            Log::warning('NotifyAttendanceIncident: incidencia sin empleado.', [
                'incident_id' => $incident->id,
            ]);

            $references = new RecipientReferences;
        } else {
            $references = new RecipientReferences(employeeIds: [$employee->id]);
        }

        return $this->register->execute(RegisterNotificationRequest::fromArray([
            'type' => NotificationType::AttendanceIncident->value,
            'source_module' => 'operations',
            'event_type' => 'AttendanceIncidentRegistered',
            'event_key' => "attendance-incident-registered:{$incident->id}",
            'event_id' => (string) $incident->id,
            'references' => $references,
            'channels' => ['webex'],
            'context' => [
                'incident_id' => $incident->id,
                'employee_id' => $incident->employee_id,
                'incident_type' => $incident->type?->name ?? $event->typeCode,
                'incident_type_code' => $event->typeCode,
                'incident_date' => $incident->incident_date?->toDateString(),
                'start_time' => $incident->start_time,
                'end_time' => $incident->end_time,
                'action_url' => route('schedules.my-schedule'),
            ],
            'severity' => 'warning',
            'occurred_at' => $incident->created_at?->toIso8601String(),
        ]));
    }
}
