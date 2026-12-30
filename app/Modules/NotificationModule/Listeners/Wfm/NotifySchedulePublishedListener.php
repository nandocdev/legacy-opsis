<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Listeners\Wfm;

use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RecipientReferences;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\DTOs\RegisterNotificationResult;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Shared\Enums\NotificationType;
use App\Modules\WfmModule\Events\WeeklySchedulePublished;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

// NTF-024: Adaptador WeeklySchedulePublished → NotificationModule.
// Destinatarios: empleados con asignaciones en la programación publicada (regla real WFM).
class NotifySchedulePublishedListener implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(
        private readonly RegisterNotificationAction $register,
    ) {}

    public function handle(WeeklySchedulePublished $event): RegisterNotificationResult
    {
        $schedule = WeeklySchedule::query()->findOrFail($event->weeklySchedule->id ?? null);

        $employeeIds = $schedule->assignments()
            ->whereNotNull('employee_id')
            ->distinct()
            ->pluck('employee_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($employeeIds === []) {
            Log::warning('NotifySchedulePublished: programación sin empleados asignados.', [
                'schedule_id' => $schedule->id,
            ]);
        }

        return $this->register->execute(RegisterNotificationRequest::fromArray([
            'type' => NotificationType::SchedulePublished->value,
            'source_module' => 'wfm',
            'event_type' => 'WeeklySchedulePublished',
            'event_key' => "weekly-schedule-published:{$schedule->id}",
            'event_id' => (string) $schedule->id,
            'references' => new RecipientReferences(employeeIds: $employeeIds),
            'channels' => ['webex'],
            'context' => [
                'schedule_id' => $schedule->id,
                'week_start_date' => $schedule->week_start_date?->toDateString(),
                'week_end_date' => $schedule->week_end_date?->toDateString(),
                'status' => $schedule->status,
                'action_url' => route('schedules.my-schedule'),
            ],
            'severity' => 'info',
            'occurred_at' => $schedule->published_at?->toIso8601String() ?? now()->toIso8601String(),
        ]));
    }
}
