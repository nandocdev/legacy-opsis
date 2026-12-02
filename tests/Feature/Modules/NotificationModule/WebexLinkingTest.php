<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\GenerateWebexLinkChallengeAction;
use App\Modules\NotificationModule\Actions\UnlinkWebexAccountAction;
use App\Modules\NotificationModule\Actions\VerifyWebexLinkCodeAction;
use App\Modules\NotificationModule\Exceptions\WebexLinkException;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Models\NotificationLinkChallenge;
use App\Modules\NotificationModule\Models\NotificationWebexInboundEvent;
use App\Modules\NotificationModule\Services\NotificationActivationPolicy;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use Illuminate\Support\Facades\Http;

function webexApiFake(string $personId = 'person-1', string $text = 'CODE', string $roomType = 'direct', string $replyId = 'reply-1'): void
{
    Http::fake([
        'https://webexapis.com/v1/messages/*' => Http::response([
            'id' => 'msg-1', 'personId' => $personId,
            'personEmail' => 'op@example.test', 'roomId' => 'room-1', 'text' => $text,
        ], 200),
        'https://webexapis.com/v1/rooms/*' => Http::response(['id' => 'room-1', 'type' => $roomType], 200),
        'https://webexapis.com/v1/messages' => Http::response(['id' => $replyId], 200),
    ]);
}

function webhookPayload(array $overrides = []): array
{
    return array_merge([
        'resource' => 'messages',
        'event' => 'created',
        'secret' => 's3cr3t',
        'data' => ['id' => 'msg-1', 'roomId' => 'room-1', 'personId' => 'person-1', 'personEmail' => 'op@example.test'],
    ], $overrides);
}

function withWebhookSecret(): void
{
    config(['services.webex.webhook_secret' => 's3cr3t']);
}

it('genera desafíos con hash, expiración y revocación de anteriores', function () {
    $user = User::factory()->create();

    $first = app(GenerateWebexLinkChallengeAction::class)->execute($user->id);
    $second = app(GenerateWebexLinkChallengeAction::class)->execute($user->id);

    expect($first->code)->toMatch('/^OPSIS-[A-Z0-9]{4}-[A-Z0-9]{4}$/')
        ->and($first->code)->not->toBe($second->code);

    $rows = NotificationLinkChallenge::where('user_id', $user->id)->get();

    expect($rows)->toHaveCount(2)
        ->and($rows->pluck('code_hash')->all())->each->not->toContain($first->code)
        ->and($rows->firstWhere('code_hash', hash('sha256', $first->code))->revoked_at)->not->toBeNull()
        ->and($rows->firstWhere('code_hash', hash('sha256', $second->code))->revoked_at)->toBeNull();
});

it('verifica y vincula, y rechaza reuso, otro usuario y vencidos', function () {
    $user = User::factory()->create();
    $code = app(GenerateWebexLinkChallengeAction::class)->execute($user->id)->code;

    $account = app(VerifyWebexLinkCodeAction::class)->execute($code, 'person-1', 'op@example.test');

    expect($account->user_id)->toBe($user->id)
        ->and($account->is_verified)->toBeTrue()
        ->and($account->is_active)->toBeTrue();

    // Reuso del mismo código.
    expect(fn () => app(VerifyWebexLinkCodeAction::class)->execute($code, 'person-1', null))
        ->toThrow(WebexLinkException::class);

    // Identidad ya vinculada a otro usuario.
    $other = User::factory()->create();
    $otherCode = app(GenerateWebexLinkChallengeAction::class)->execute($other->id)->code;

    expect(fn () => app(VerifyWebexLinkCodeAction::class)->execute($otherCode, 'person-1', null))
        ->toThrow(WebexLinkException::class, 'ya está vinculada');

    // Vencido.
    $expiredCode = app(GenerateWebexLinkChallengeAction::class)->execute($other->id)->code;
    $this->travel(11)->minutes();

    expect(fn () => app(VerifyWebexLinkCodeAction::class)->execute($expiredCode, 'person-9', null))
        ->toThrow(WebexLinkException::class);

    // Código inexistente.
    expect(fn () => app(VerifyWebexLinkCodeAction::class)->execute('OPSIS-XXXX-YYYY', 'person-9', null))
        ->toThrow(WebexLinkException::class);
});

it('limita intentos y desvincula conservando historial', function () {
    $user = User::factory()->create();
    $code = app(GenerateWebexLinkChallengeAction::class)->execute($user->id)->code;

    // Agota intentos con un desafío válido pero haciendo fallar la vinculación:
    // vinculamos la identidad a otro usuario primero.
    $other = User::factory()->create();
    $otherCode = app(GenerateWebexLinkChallengeAction::class)->execute($other->id)->code;
    app(VerifyWebexLinkCodeAction::class)->execute($otherCode, 'person-X', null);

    foreach (range(1, 5) as $i) {
        try {
            app(VerifyWebexLinkCodeAction::class)->execute($code, 'person-X', null);
        } catch (WebexLinkException) {
        }
    }

    expect(fn () => app(VerifyWebexLinkCodeAction::class)->execute($code, 'person-Y', null))
        ->toThrow(WebexLinkException::class);

    // Desvinculación propia.
    expect(app(UnlinkWebexAccountAction::class)->execute($user->id))->toBeFalse();

    $mine = app(GenerateWebexLinkChallengeAction::class)->execute($user->id)->code;
    app(VerifyWebexLinkCodeAction::class)->execute($mine, 'person-M', null);

    expect(app(UnlinkWebexAccountAction::class)->execute($user->id))->toBeTrue()
        ->and(NotificationChannelAccount::where('user_id', $user->id)->where('is_active', true)->count())->toBe(0)
        ->and(NotificationChannelAccount::where('user_id', $user->id)->count())->toBe(1);

    // Desvinculada: ya no permite entregas (usa el Job real con canal real).
    $delivery = pendingJobDelivery($user->id);
    (new ProcessNotificationDeliveryJob($delivery->id))->handle(app(NotificationChannelRegistry::class), app(NotificationActivationPolicy::class));

    expect($delivery->fresh()->status)->toBe('skipped');
});

it('procesa el webhook de extremo a extremo', function () {
    withWebhookSecret();

    $user = User::factory()->create();
    $code = app(GenerateWebexLinkChallengeAction::class)->execute($user->id)->code;
    webexApiFake('person-1', $code);

    $response = $this->postJson('/webhooks/webex', webhookPayload());

    $response->assertOk()->assertJsonPath('outcome', 'linked');

    expect(NotificationChannelAccount::where('user_id', $user->id)->where('is_active', true)->exists())->toBeTrue()
        ->and(NotificationWebexInboundEvent::where('webex_message_id', 'msg-1')->firstOrFail()->code_matched)->toBeTrue();

    Http::assertSent(fn ($r) => str_contains($r->url(), 'messages') && ($r['toPersonId'] ?? null) === 'person-1');
});

it('ignora reintentos del mismo evento de Webex', function () {
    withWebhookSecret();

    $user = User::factory()->create();
    $code = app(GenerateWebexLinkChallengeAction::class)->execute($user->id)->code;
    webexApiFake('person-1', $code);

    $this->postJson('/webhooks/webex', webhookPayload())->assertOk()->assertJsonPath('outcome', 'linked');

    $retry = $this->postJson('/webhooks/webex', webhookPayload());
    $retry->assertOk()->assertJsonPath('outcome', 'duplicate');
});

it('responde ante códigos inválidos sin exponer datos', function () {
    withWebhookSecret();

    webexApiFake('person-9', 'OPSIS-AAAA-BBBB');
    $bad = $this->postJson('/webhooks/webex', webhookPayload(['data' => ['id' => 'msg-2', 'roomId' => 'room-1']]));
    $bad->assertOk()->assertJsonPath('outcome', 'invalid');

    expect($bad->getContent())->not->toContain('OPSIS-');
});

it('rechaza webhooks sin secreto, inválidos o fuera de DM', function () {
    withWebhookSecret();

    $this->postJson('/webhooks/webex', webhookPayload(['secret' => 'otra']))
        ->assertForbidden();

    $this->postJson('/webhooks/webex', ['secret' => 's3cr3t', 'resource' => 'messages', 'event' => 'created'])
        ->assertUnprocessable();

    // Sala grupal: ignorado sin vincular.
    webexApiFake('person-1', 'OPSIS-AAAA-BBBB', 'group');
    $group = $this->postJson('/webhooks/webex', webhookPayload());
    $group->assertOk()->assertJsonPath('outcome', 'ignored');

    expect(NotificationChannelAccount::count())->toBe(0);
});

it('flujo completo hasta la entrega con identidad vinculada', function () {
    withWebhookSecret();

    $user = User::factory()->create();
    $code = app(GenerateWebexLinkChallengeAction::class)->execute($user->id)->code;
    webexApiFake('person-7', $code, 'direct', 'delivered-1');

    $this->postJson('/webhooks/webex', webhookPayload())->assertOk();

    expect(NotificationChannelAccount::where('user_id', $user->id)->count())->toBe(1);

    $delivery = pendingJobDelivery($user->id);

    config(['services.webex.bot_token' => 'test-token']);

    (new ProcessNotificationDeliveryJob($delivery->id))->handle(app(NotificationChannelRegistry::class), app(NotificationActivationPolicy::class));

    $fresh = $delivery->fresh();

    expect($fresh->status)->toBe('delivered')
        ->and($fresh->external_message_id)->toBe('delivered-1');

    Http::assertSent(fn ($r) => ($r['toPersonId'] ?? null) === 'person-7');
});
