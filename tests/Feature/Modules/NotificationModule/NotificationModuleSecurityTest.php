<?php

declare(strict_types=1);

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\AdminUnlinkChannelAccountAction;
use App\Modules\NotificationModule\Actions\GenerateWebexLinkChallengeAction;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\Actions\UnlinkWebexAccountAction;
use App\Modules\NotificationModule\Actions\VerifyWebexLinkCodeAction;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Livewire\Admin\ManageChannelAccounts;
use App\Modules\NotificationModule\Livewire\Admin\ManageNotificationDeliveries;
use App\Modules\NotificationModule\Livewire\Admin\ShowNotificationDelivery;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Queries\GetNotificationLogDeliverySummaryQuery;
use App\Modules\NotificationModule\Queries\GetNotificationLogDetailQuery;
use App\Modules\NotificationModule\Queries\ListNotificationLogDeliveriesQuery;
use App\Shared\Enums\NotificationType;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

function makeSecurityAdmin(): User
{
    $user = User::factory()->create();
    Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

function makeSecurityLog(User $recipient): array
{
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'SEC-'.uniqid(),
        'severity' => 'warning',
        'references' => ['userIds' => [$recipient->id]],
        'channels' => ['webex'],
    ]));

    return ['log' => $result->log->fresh(), 'delivery' => $result->deliveries->first()->fresh()];
}

it('bloquea rutas admin de notificaciones a usuarios no autorizados', function () {
    $log = makeSecurityLog(User::factory()->create())['log'];

    $this->get(route('admin.notification-channel-accounts'))->assertRedirect();
    $this->get(route('admin.notification-deliveries'))->assertRedirect();
    $this->get(route('admin.notification-deliveries.show', $log->id))->assertRedirect();

    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.notification-channel-accounts'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.notification-deliveries'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.notification-deliveries.show', $log->id))->assertForbidden();
});

it('protege componentes Livewire admin contra acceso directo no autorizado', function () {
    $log = makeSecurityLog(User::factory()->create())['log'];
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(ManageChannelAccounts::class)->assertForbidden();
    Livewire::actingAs($user)->test(ManageNotificationDeliveries::class)->assertForbidden();
    Livewire::actingAs($user)->test(ShowNotificationDelivery::class, ['notificationLog' => $log->id])->assertForbidden();
});

it('impide que un usuario autenticado desvincule cuenta ajena por acción de autoservicio', function () {
    $owner = User::factory()->create();
    $attacker = User::factory()->create();
    $code = app(GenerateWebexLinkChallengeAction::class)->execute($owner->id)->code;
    app(VerifyWebexLinkCodeAction::class)->execute($code, 'person-sec-1', 'sec@example.test');

    $this->actingAs($attacker);
    expect(fn () => app(UnlinkWebexAccountAction::class)->execute($owner->id))
        ->toThrow(HttpException::class);

    expect(NotificationChannelAccount::where('user_id', $owner->id)->where('is_active', true)->exists())->toBeTrue();
});

it('impide que un usuario autenticado genere challenge para otro usuario', function () {
    $owner = User::factory()->create();
    $attacker = User::factory()->create();
    $this->actingAs($attacker);

    expect(fn () => app(GenerateWebexLinkChallengeAction::class)->execute($owner->id))
        ->toThrow(HttpException::class);
});

it('no expone response ni context en el detalle administrativo', function () {
    $admin = makeSecurityAdmin();
    $recipient = User::factory()->create();
    $data = makeSecurityLog($recipient);
    NotificationLogDelivery::whereKey($data['delivery']->id)->update(['response' => ['token' => 'SECRET_TOKEN', 'secret' => 'SECRET_VALUE']]);
    NotificationLog::whereKey($data['log']->id)->update(['context' => ['api_key' => 'SECRET_CTX']]);

    $html = Livewire::actingAs($admin)
        ->test(ShowNotificationDelivery::class, ['notificationLog' => $data['log']->id])
        ->html();

    expect($html)->not->toContain('SECRET_TOKEN')
        ->and($html)->not->toContain('SECRET_VALUE')
        ->and($html)->not->toContain('SECRET_CTX')
        ->and($html)->not->toContain('api_key');
});

it('audita la desvinculación administrativa con actor y sin secretos', function () {
    $admin = makeSecurityAdmin();
    $owner = User::factory()->create();
    $code = app(GenerateWebexLinkChallengeAction::class)->execute($owner->id)->code;
    $account = app(VerifyWebexLinkCodeAction::class)->execute($code, 'person-audit-1', 'audit@example.test');

    $this->actingAs($admin);
    app(AdminUnlinkChannelAccountAction::class)->execute($account->id);

    $audit = AuditLog::query()->where('entity_type', NotificationChannelAccount::class)->where('entity_id', (string) $account->id)->latest('id')->first();

    expect($audit)->not->toBeNull()
        ->and($audit->action)->toBe('admin_unlinked')
        ->and($audit->user_id)->toBe($admin->id)
        ->and($audit->actor_email)->toBe($admin->email)
        ->and(json_encode($audit->before))->not->toContain('SECRET')
        ->and(json_encode($audit->after))->not->toContain('bot_token');
});

it('valida firma X-Spark-Signature en webhook webex', function () {
    config(['services.webex.webhook_secret' => 's3cr3t']);
    $user = User::factory()->create();
    $code = app(GenerateWebexLinkChallengeAction::class)->execute($user->id)->code;

    Http::fake([
        'https://webexapis.com/v1/messages/*' => Http::response([
            'id' => 'msg-sig-1', 'personId' => 'person-sig-1',
            'personEmail' => 'sig@example.test', 'roomId' => 'room-1', 'text' => $code,
        ], 200),
        'https://webexapis.com/v1/rooms/*' => Http::response(['id' => 'room-1', 'type' => 'direct'], 200),
        'https://webexapis.com/v1/messages' => Http::response(['id' => 'reply-sig'], 200),
    ]);

    $payload = [
        'resource' => 'messages',
        'event' => 'created',
        'data' => ['id' => 'msg-sig-1', 'roomId' => 'room-1'],
    ];
    $body = json_encode($payload);
    $signature = hash_hmac('sha1', $body, 's3cr3t');

    $this->call('POST', '/webhooks/webex', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_SPARK_SIGNATURE' => $signature,
    ], $body)->assertOk()->assertJsonPath('outcome', 'linked');
});

it('rechaza webhook con firma X-Spark-Signature inválida', function () {
    config(['services.webex.webhook_secret' => 's3cr3t']);
    $payload = ['resource' => 'messages', 'event' => 'created', 'data' => ['id' => 'x', 'roomId' => 'y']];
    $body = json_encode($payload);

    $this->call('POST', '/webhooks/webex', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_SPARK_SIGNATURE' => 'bad-signature',
    ], $body)->assertForbidden();
});

it('rechaza webhook sin secreto configurado (fail-closed)', function () {
    config(['services.webex.webhook_secret' => '']);
    $payload = ['resource' => 'messages', 'event' => 'created', 'secret' => '', 'data' => ['id' => 'x', 'roomId' => 'y']];

    $this->postJson('/webhooks/webex', $payload)->assertForbidden();
});

it('rechaza AdminUnlinkChannelAccountAction para usuario sin admin.system', function () {
    $owner = User::factory()->create();
    $code = app(GenerateWebexLinkChallengeAction::class)->execute($owner->id)->code;
    $account = app(VerifyWebexLinkCodeAction::class)->execute($code, 'person-sec-2', 'sec2@example.test');

    $this->actingAs(User::factory()->create());
    expect(fn () => app(AdminUnlinkChannelAccountAction::class)->execute($account->id))
        ->toThrow(AuthorizationException::class);
});

it('queries admin exigen admin.system como defensa en profundidad', function () {
    $this->actingAs(User::factory()->create());
    $log = makeSecurityLog(User::factory()->create())['log'];

    expect(fn () => app(GetNotificationLogDetailQuery::class)->execute($log->id))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(GetNotificationLogDeliverySummaryQuery::class)->execute($log->id))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(ListNotificationLogDeliveriesQuery::class)->execute($log->id))
        ->toThrow(AuthorizationException::class);
});
