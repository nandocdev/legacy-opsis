<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Shared\Enums\NotificationType;

function createNotificationLog(array $overrides = []): NotificationLog
{
    return NotificationLog::create(array_merge([
        'type' => NotificationType::LeaveRequestCreated,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'LR-'.uniqid(),
        'context' => ['leave_id' => 1],
        'severity' => 'info',
        'occurred_at' => now(),
    ], $overrides));
}

it('usa las tablas y claves del Registry', function () {
    $log = new NotificationLog;
    $recipient = new NotificationLogRecipient;
    $delivery = new NotificationLogDelivery;
    $account = new NotificationChannelAccount;

    expect($log->getTable())->toBe('notification_logs')
        ->and($recipient->getTable())->toBe('notification_log_recipients')
        ->and($delivery->getTable())->toBe('notification_log_deliveries')
        ->and($account->getTable())->toBe('notification_channel_accounts')
        ->and($log->getIncrementing())->toBeTrue()
        ->and($log->getKeyType())->toBe('int')
        ->and($log->usesTimestamps())->toBeTrue();
});

it('persiste y recupera el grafo log → destinatarios → entregas', function () {
    $user = User::factory()->create();
    $log = createNotificationLog(['context' => ['leave_id' => 7, 'days' => 3]]);

    $recipient = NotificationLogRecipient::create([
        'notification_log_id' => $log->id,
        'user_id' => $user->id,
    ]);

    $delivery = NotificationLogDelivery::create([
        'notification_log_recipient_id' => $recipient->id,
        'channel' => 'webex',
        'status' => 'delivered',
        'attempts' => 2,
        'sent_at' => now(),
        'delivered_at' => now(),
        'external_message_id' => 'msg-1',
        'response' => ['id' => 'msg-1'],
    ]);

    expect($log->id)->toBeInt()
        ->and($log->fresh()->type)->toBe(NotificationType::LeaveRequestCreated)
        ->and($log->fresh()->context)->toEqualCanonicalizing(['leave_id' => 7, 'days' => 3])
        ->and($recipient->fresh()->user->id)->toBe($user->id)
        ->and($delivery->fresh()->attempts)->toBe(2)
        ->and($delivery->fresh()->response)->toBe(['id' => 'msg-1']);

    // Navegación y eager loading
    $loaded = NotificationLog::with(['recipients.user', 'recipients.deliveries'])->find($log->id);

    expect($loaded->recipients)->toHaveCount(1)
        ->and($loaded->recipients->first()->deliveries)->toHaveCount(1)
        ->and($loaded->recipients()->count())->toBe(1)
        ->and($recipient->notificationLog->id)->toBe($log->id)
        ->and($delivery->recipient->id)->toBe($recipient->id);
});

it('persiste cuentas de canal con booleanos y fechas', function () {
    $user = User::factory()->create();

    $account = NotificationChannelAccount::create([
        'user_id' => $user->id,
        'channel' => 'webex',
        'external_user_id' => 'person-1',
        'external_email' => 'op@example.test',
        'is_verified' => true,
        'linked_at' => now(),
        'verified_at' => now(),
    ]);

    $fresh = $account->fresh();

    expect($fresh->is_verified)->toBeTrue()
        ->and($fresh->is_active)->toBeTrue()
        ->and($fresh->linked_at)->not->toBeNull()
        ->and($fresh->user->id)->toBe($user->id);
});
