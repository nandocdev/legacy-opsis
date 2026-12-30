<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\Listeners\Wfm\NotifySchedulePublishedListener;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Shared\Enums\NotificationType;
use App\Modules\WfmModule\Events\WeeklySchedulePublished;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;

function runSchedulePublished(WeeklySchedule $schedule, int $publishedBy = 1): void
{
    (new NotifySchedulePublishedListener(app(RegisterNotificationAction::class)))
        ->handle(new WeeklySchedulePublished($schedule, $publishedBy));
}

it('NTF-024: notifica solo a empleados asignados a la programación', function () {
    $u1 = User::factory()->create();
    $u2 = User::factory()->create();
    $uOther = User::factory()->create();
    $e1 = Employee::factory()->create(['user_id' => $u1->id]);
    $e2 = Employee::factory()->create(['user_id' => $u2->id]);
    Employee::factory()->create(['user_id' => $uOther->id]);

    $schedule = WeeklySchedule::create([
        'week_start_date' => '2026-12-07',
        'week_end_date' => '2026-12-13',
        'status' => 'published',
        'published_at' => now(),
    ]);

    WeeklyScheduleAssignment::factory()->create(['weekly_schedule_id' => $schedule->id, 'employee_id' => $e1->id]);
    WeeklyScheduleAssignment::factory()->create(['weekly_schedule_id' => $schedule->id, 'employee_id' => $e2->id]);

    runSchedulePublished($schedule);

    $log = NotificationLog::firstOrFail();
    $ids = NotificationLogRecipient::pluck('user_id')->sort()->values()->all();

    expect($log->type)->toBe(NotificationType::SchedulePublished)
        ->and($log->event_key)->toBe("weekly-schedule-published:{$schedule->id}")
        ->and($ids)->toBe(collect([$u1->id, $u2->id])->sort()->values()->all())
        ->and($ids)->not->toContain($uOther->id);
});

it('NTF-024: publicación sin asignaciones registra log sin destinatarios', function () {
    $schedule = WeeklySchedule::create([
        'week_start_date' => '2026-12-14',
        'week_end_date' => '2026-12-20',
        'status' => 'published',
        'published_at' => now(),
    ]);

    runSchedulePublished($schedule);

    expect(NotificationLog::count())->toBe(1)
        ->and(NotificationLogRecipient::count())->toBe(0);
});

it('NTF-024: es idempotente', function () {
    $u = User::factory()->create();
    $e = Employee::factory()->create(['user_id' => $u->id]);
    $schedule = WeeklySchedule::create([
        'week_start_date' => '2026-12-21',
        'week_end_date' => '2026-12-27',
        'status' => 'published',
        'published_at' => now(),
    ]);
    WeeklyScheduleAssignment::factory()->create(['weekly_schedule_id' => $schedule->id, 'employee_id' => $e->id]);

    runSchedulePublished($schedule);
    expect(fn () => runSchedulePublished($schedule))->toThrow(QueryException::class);
    expect(NotificationLog::count())->toBe(1);
});

it('NTF-024: listener es afterCommit y ShouldQueue', function () {
    $listener = app(NotifySchedulePublishedListener::class);
    expect($listener)->toBeInstanceOf(ShouldQueue::class)->and($listener->afterCommit)->toBeTrue();
});
