<?php

declare(strict_types=1);

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\AdminUnlinkChannelAccountAction;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Livewire\Admin\ManageChannelAccounts;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Services\NotificationActivationPolicy;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Shared\Enums\NotificationType;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Fakes\FakeNotificationChannel;

function makeChannelAdmin(): User
{
    $user = User::factory()->create();
    Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

function linkedAccount(User $user, array $overrides = []): NotificationChannelAccount
{
    return NotificationChannelAccount::create(array_merge([
        'user_id' => $user->id,
        'channel' => 'webex',
        'external_user_id' => 'person-'.uniqid(),
        'external_email' => $user->email,
        'is_verified' => true,
        'is_active' => true,
        'linked_at' => now(),
        'verified_at' => now(),
    ], $overrides));
}

it('requiere autenticación y permiso admin.system para la vista administrativa', function () {
    $this->get(route('admin.notification-channel-accounts'))->assertRedirect();

    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.notification-channel-accounts'))->assertForbidden();
});

it('lista vinculaciones con filtros y búsqueda', function () {
    $admin = makeChannelAdmin();
    $u1 = User::factory()->create(['name' => 'Ana Webex', 'email' => 'ana@example.test']);
    $u2 = User::factory()->create(['name' => 'Beto Sin Verificar', 'email' => 'beto@example.test']);
    linkedAccount($u1, ['external_user_id' => 'person-ana', 'is_verified' => true]);
    linkedAccount($u2, ['external_user_id' => 'person-beto', 'is_verified' => false]);

    Livewire::actingAs($admin)
        ->test(ManageChannelAccounts::class)
        ->assertSee('Ana Webex')
        ->assertSee('Beto Sin Verificar')
        ->set('status', 'verified')
        ->assertSee('Ana Webex')
        ->assertDontSee('Beto Sin Verificar')
        ->set('status', 'pending')
        ->assertSee('Beto Sin Verificar')
        ->set('status', '')
        ->set('search', 'ana@')
        ->assertSee('Ana Webex')
        ->assertDontSee('Beto Sin Verificar');
});

it('permite identificar usuarios sin vinculación activa', function () {
    $admin = makeChannelAdmin();
    $linked = User::factory()->create(['name' => 'Con Vinculo']);
    $noLink = User::factory()->create(['name' => 'Sin Vinculo']);
    linkedAccount($linked);

    Livewire::actingAs($admin)
        ->test(ManageChannelAccounts::class)
        ->set('status', 'no_linked')
        ->assertSee('Sin Vinculo')
        ->assertDontSee('Con Vinculo');
});

it('desvincula administrativamente con auditoría y baja lógica', function () {
    $admin = makeChannelAdmin();
    $target = User::factory()->create();
    $account = linkedAccount($target, ['external_user_id' => 'person-admin-unlink']);

    Livewire::actingAs($admin)
        ->test(ManageChannelAccounts::class)
        ->call('unlink', $account->id)
        ->assertDispatched('toast-show');

    $fresh = $account->fresh();
    expect($fresh->is_active)->toBeFalse()
        ->and($fresh->unlinked_at)->not->toBeNull()
        ->and($fresh->is_verified)->toBeTrue();

    $audit = AuditLog::query()
        ->where('entity_type', NotificationChannelAccount::class)
        ->where('entity_id', (string) $account->id)
        ->where('action', 'admin_unlinked')
        ->latest('id')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->user_id)->toBe($admin->id)
        ->and($audit->after['is_active'])->toBeFalse()
        ->and($audit->before['is_active'])->toBeTrue();
});

it('no permite desvinculación administrativa sin permiso', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();
    $account = linkedAccount($target);

    expect(fn () => app(AdminUnlinkChannelAccountAction::class)->execute($account->id))
        ->toThrow(AuthorizationException::class);

    $this->actingAs($user);
    expect(fn () => app(AdminUnlinkChannelAccountAction::class)->execute($account->id))
        ->toThrow(AuthorizationException::class);

    expect($account->fresh()->is_active)->toBeTrue();
});

it('entregas pendientes quedan skipped no-linked-account al procesarse tras desvincular', function () {
    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => true]);

    $admin = makeChannelAdmin();
    $target = User::factory()->create();
    linkedAccount($target, ['external_user_id' => 'person-pending']);

    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'A03-'.uniqid(),
        'references' => ['userIds' => [$target->id]],
        'channels' => ['webex'],
    ]));

    $delivery = $result->deliveries->firstOrFail();
    expect($delivery->status)->toBe('pending');

    $this->actingAs($admin);
    app(AdminUnlinkChannelAccountAction::class)->execute(NotificationChannelAccount::first()->id);

    $fake = new FakeNotificationChannel(ChannelSendResult::success('ext-should-not-send'));
    $registry = new NotificationChannelRegistry;
    $registry->register('webex', FakeNotificationChannel::class);
    app()->instance(NotificationChannelRegistry::class, $registry);
    app()->instance(FakeNotificationChannel::class, $fake);

    (new ProcessNotificationDeliveryJob($delivery->id))->handle($registry, app(NotificationActivationPolicy::class));

    expect($delivery->fresh()->status)->toBe('skipped')
        ->and($delivery->fresh()->last_error)->toBe('no-linked-account')
        ->and($fake->calls)->toHaveCount(0);
});
