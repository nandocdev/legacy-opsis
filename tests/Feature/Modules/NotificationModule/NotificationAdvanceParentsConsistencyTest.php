<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\Contracts\NotificationChannelInterface;
use App\Modules\NotificationModule\DTOs\ChannelDeliveryContext;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Shared\Enums\NotificationType;

class A093FakeChannel implements NotificationChannelInterface
{
    public function name(): string
    {
        return 'webex';
    }

    public function requiresLinkedAccount(): bool
    {
        return false;
    }

    public function send(ChannelDeliveryContext $context): ChannelSendResult
    {
        return ChannelSendResult::success('ext-a093');
    }
}

function a093Registry(): NotificationChannelRegistry
{
    $registry = new NotificationChannelRegistry;
    $registry->register('webex', A093FakeChannel::class);

    return $registry;
}

function a093Register(string $key, array $userIds, array $channels = ['webex']): array
{
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => $key,
        'references' => ['userIds' => $userIds],
        'channels' => $channels,
    ]));

    return ['log' => $result->log->fresh(), 'recipients' => $result->recipients, 'deliveries' => $result->deliveries];
}

function a093Terminalize(int $deliveryId, string $status): void
{
    $map = [
        'delivered' => ['status' => 'delivered', 'sent_at' => now(), 'delivered_at' => now(), 'last_error' => null],
        'failed' => ['status' => 'failed', 'failed_at' => now(), 'last_error' => 'err'],
        'skipped' => ['status' => 'skipped', 'last_error' => 'skipped'],
        'cancelled' => ['status' => 'cancelled', 'last_error' => 'cancelled'],
    ];
    NotificationLogDelivery::whereKey($deliveryId)->update($map[$status]);
    $delivery = NotificationLogDelivery::query()->findOrFail($deliveryId);
    $job = new ProcessNotificationDeliveryJob($deliveryId);
    $ref = new ReflectionClass($job);
    $m = $ref->getMethod('advanceParents');
    $m->setAccessible(true);
    $m->invoke($job, $delivery);
}

it('Caso A secuencial: dos deliveries del mismo recipient promueven recipient y log', function () {
    $user = User::factory()->create();
    $data = a093Register('A093-A-'.uniqid('', true), [$user->id], ['webex', 'email']);
    $recipient = $data['recipients']->first();
    $ids = NotificationLogDelivery::where('notification_log_recipient_id', $recipient->id)->orderBy('id')->pluck('id')->all();
    expect($ids)->toHaveCount(2);

    a093Terminalize($ids[0], 'delivered');
    expect(NotificationLogRecipient::find($recipient->id)->status)->toBe('pending');

    a093Terminalize($ids[1], 'failed');
    expect(NotificationLogRecipient::find($recipient->id)->status)->toBe('processed')
        ->and(NotificationLog::find($recipient->notification_log_id)->status)->toBe('processed');
});

it('Caso B: recipients diferentes del mismo log promueven log cuando ambos terminan', function () {
    $u1 = User::factory()->create();
    $u2 = User::factory()->create();
    $data = a093Register('A093-B-'.uniqid('', true), [$u1->id, $u2->id], ['webex']);
    $recipients = NotificationLogRecipient::where('notification_log_id', $data['log']->id)->orderBy('id')->get();
    expect($recipients)->toHaveCount(2);

    $d1 = NotificationLogDelivery::where('notification_log_recipient_id', $recipients[0]->id)->firstOrFail();
    $d2 = NotificationLogDelivery::where('notification_log_recipient_id', $recipients[1]->id)->firstOrFail();

    a093Terminalize($d1->id, 'delivered');
    expect(NotificationLogRecipient::find($recipients[0]->id)->status)->toBe('processed')
        ->and(NotificationLog::find($data['log']->id)->status)->toBe('pending');

    a093Terminalize($d2->id, 'skipped');
    expect(NotificationLogRecipient::find($recipients[1]->id)->status)->toBe('processed')
        ->and(NotificationLog::find($data['log']->id)->status)->toBe('processed');
});

it('Caso C: tres deliveries en distintos ordenes mantienen consistencia', function () {
    $user = User::factory()->create();
    $data = a093Register('A093-C-'.uniqid('', true), [$user->id], ['webex', 'email', 'sms']);
    $recipient = $data['recipients']->first();
    $ids = NotificationLogDelivery::where('notification_log_recipient_id', $recipient->id)->orderBy('id')->pluck('id')->all();
    expect($ids)->toHaveCount(3);

    a093Terminalize($ids[1], 'failed');
    a093Terminalize($ids[2], 'delivered');
    expect(NotificationLogRecipient::find($recipient->id)->status)->toBe('pending');

    a093Terminalize($ids[0], 'skipped');
    expect(NotificationLogRecipient::find($recipient->id)->status)->toBe('processed');
});

it('Caso D: advanceParents es idempotente en delivery ya terminalizada', function () {
    $user = User::factory()->create();
    $data = a093Register('A093-D-'.uniqid('', true), [$user->id], ['webex']);
    $delivery = $data['deliveries']->first();

    a093Terminalize($delivery->id, 'delivered');
    $recipientId = $delivery->notification_log_recipient_id;
    $logId = NotificationLogRecipient::find($recipientId)->notification_log_id;

    expect(NotificationLogRecipient::find($recipientId)->status)->toBe('processed')
        ->and(NotificationLog::find($logId)->status)->toBe('processed');

    // Ejecutar de nuevo: no debe cambiar ni fallar.
    a093Terminalize($delivery->id, 'delivered');
    a093Terminalize($delivery->id, 'delivered');

    expect(NotificationLogRecipient::find($recipientId)->status)->toBe('processed')
        ->and(NotificationLog::find($logId)->status)->toBe('processed');
});

it('Caso E: pending y sending impiden promoción prematura', function () {
    $user = User::factory()->create();
    $data = a093Register('A093-E-'.uniqid('', true), [$user->id], ['webex', 'email']);
    $recipient = $data['recipients']->first();
    $ids = NotificationLogDelivery::where('notification_log_recipient_id', $recipient->id)->orderBy('id')->pluck('id')->all();

    a093Terminalize($ids[0], 'delivered');
    NotificationLogDelivery::whereKey($ids[1])->update(['status' => 'sending']);
    $d1 = NotificationLogDelivery::find($ids[0]);
    $job = new ProcessNotificationDeliveryJob($ids[0]);
    $ref = new ReflectionClass($job);
    $m = $ref->getMethod('advanceParents');
    $m->setAccessible(true);
    $m->invoke($job, $d1);

    expect(NotificationLogRecipient::find($recipient->id)->status)->toBe('pending')
        ->and(NotificationLog::find($recipient->notification_log_id)->status)->toBe('pending');

    NotificationLogDelivery::whereKey($ids[1])->update(['status' => 'pending']);
    $m->invoke($job, $d1);
    expect(NotificationLogRecipient::find($recipient->id)->status)->toBe('pending');
});
