<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\Listeners\Wfm\NotifyShiftSwapListener;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Shared\Enums\NotificationType;
use App\Modules\WfmModule\Events\ShiftSwapApproved;
use App\Modules\WfmModule\Events\ShiftSwapRequested;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;

function makeSwap(array $overrides = []): ShiftSwapRequest
{
    $requester = User::factory()->create();
    $recipient = User::factory()->create();

    return ShiftSwapRequest::create(array_merge([
        'requester_id' => $requester->id,
        'recipient_id' => $recipient->id,
        'start_date' => now()->addDays(3)->toDateString(),
        'end_date' => now()->addDays(3)->toDateString(),
        'status' => 'pending',
        'reason' => 'Test swap',
    ], $overrides));
}

function runSwapRequested(ShiftSwapRequest $swap): void
{
    (new NotifyShiftSwapListener(app(RegisterNotificationAction::class)))
        ->handleShiftSwapRequested(new ShiftSwapRequested($swap));
}

function runSwapApproved(ShiftSwapRequest $swap, int $approverId = 999): void
{
    (new NotifyShiftSwapListener(app(RegisterNotificationAction::class)))
        ->handleShiftSwapApproved(new ShiftSwapApproved($swap, $approverId));
}

it('NTF-022: notifica al receptor y supervisor de equipo del receptor', function () {
    $supervisor = User::factory()->create();
    $team = Team::factory()->create(['supervisor_id' => $supervisor->id]);

    $requester = User::factory()->create();
    $recipient = User::factory()->create();
    Employee::factory()->create(['user_id' => $recipient->id, 'team_id' => $team->id]);

    $swap = makeSwap(['requester_id' => $requester->id, 'recipient_id' => $recipient->id]);

    runSwapRequested($swap);

    $log = NotificationLog::firstOrFail();
    $recipientUserIds = NotificationLogRecipient::pluck('user_id')->all();

    expect($log->type)->toBe(NotificationType::ShiftSwapRequested)
        ->and($log->event_key)->toBe("shift-swap-requested:{$swap->id}")
        ->and($recipientUserIds)->toContain($recipient->id, $supervisor->id)
        ->and($recipientUserIds)->not->toContain($requester->id);
});

it('NTF-022: es idempotente', function () {
    $swap = makeSwap();
    runSwapRequested($swap);

    expect(fn () => runSwapRequested($swap))->toThrow(QueryException::class);
    expect(NotificationLog::count())->toBe(1);
});

it('NTF-023: notifica a ambos empleados involucrados', function () {
    $requester = User::factory()->create();
    $recipient = User::factory()->create();
    $swap = makeSwap(['requester_id' => $requester->id, 'recipient_id' => $recipient->id]);

    runSwapApproved($swap);

    $log = NotificationLog::firstOrFail();
    $ids = NotificationLogRecipient::pluck('user_id')->sort()->values()->all();

    expect($log->type)->toBe(NotificationType::ShiftSwapApproved)
        ->and($log->event_key)->toBe("shift-swap-approved:{$swap->id}")
        ->and($ids)->toBe(collect([$requester->id, $recipient->id])->sort()->values()->all());
});

it('NTF-023: deduplica si mismo usuario aparece en ambos roles', function () {
    $user = User::factory()->create();
    $swap = makeSwap(['requester_id' => $user->id, 'recipient_id' => $user->id]);

    runSwapApproved($swap);

    expect(NotificationLogRecipient::count())->toBe(1);
});

it('NTF-023: es idempotente', function () {
    $swap = makeSwap();
    runSwapApproved($swap);

    expect(fn () => runSwapApproved($swap))->toThrow(QueryException::class);
    expect(NotificationLog::count())->toBe(1);
});

it('listeners shift swap son encolados con afterCommit', function () {
    $listener = app(NotifyShiftSwapListener::class);

    expect($listener)->toBeInstanceOf(ShouldQueue::class)
        ->and($listener->afterCommit)->toBeTrue();
});
