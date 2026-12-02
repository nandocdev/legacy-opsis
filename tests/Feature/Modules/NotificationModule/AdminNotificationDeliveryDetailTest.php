<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Livewire\Admin\ManageNotificationDeliveries;
use App\Modules\NotificationModule\Livewire\Admin\ShowNotificationDelivery;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Shared\Enums\NotificationType;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function makeDetailAdmin(): User
{
    $user = User::factory()->create();
    Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

function registerDetailLog(User $recipient, string $key = 'A05-1', string $status = 'pending', ?string $lastError = null): array
{
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => $key,
        'severity' => 'warning',
        'references' => ['userIds' => [$recipient->id]],
        'channels' => ['webex'],
    ]));

    $delivery = $result->deliveries->first();
    $delivery->update(array_filter([
        'status' => $status,
        'last_error' => $lastError,
        'failed_at' => $status === 'failed' ? now() : null,
        'sent_at' => $status === 'delivered' ? now() : null,
        'delivered_at' => $status === 'delivered' ? now() : null,
        'attempts' => $status === 'failed' ? 3 : 0,
    ], fn ($v) => $v !== null));

    return ['log' => $result->log->fresh(), 'delivery' => $delivery->fresh()];
}

it('protege el detalle con auth y admin.system', function () {
    $log = registerDetailLog(User::factory()->create())['log'];

    $this->get(route('admin.notification-deliveries.show', $log->id))->assertRedirect();
    $this->actingAs(User::factory()->create())
        ->get(route('admin.notification-deliveries.show', $log->id))
        ->assertForbidden();
});

it('devuelve 404 para log inexistente', function () {
    $admin = makeDetailAdmin();
    $this->actingAs($admin)->get(route('admin.notification-deliveries.show', 999999))->assertNotFound();
});

it('muestra detalle, destinatarios, estados y diagnóstico seguro', function () {
    $admin = makeDetailAdmin();
    $recipient = User::factory()->create(['name' => 'Ana Detalle', 'email' => 'ana.detalle@example.test']);
    $data = registerDetailLog($recipient, 'A05-det', 'failed', 'no-linked-account');

    Livewire::actingAs($admin)
        ->test(ShowNotificationDelivery::class, ['notificationLog' => $data['log']->id])
        ->assertOk()
        ->assertSee('Notificación #'.$data['log']->id)
        ->assertSee('LeaveRequestCreated')
        ->assertSee('wfm')
        ->assertSee('A05-det')
        ->assertSee('Ana Detalle')
        ->assertSee('ana.detalle@example.test')
        ->assertSee('Fallida')
        ->assertSee('Sin cuenta vinculada activa y verificada.')
        ->assertDontSee('response')
        ->assertDontSee('payload');
});

it('no expone response ni acciones operativas', function () {
    $admin = makeDetailAdmin();
    $recipient = User::factory()->create();
    $data = registerDetailLog($recipient, 'A05-safe', 'failed', 'webex-http-500');
    NotificationLogDelivery::whereKey($data['delivery']->id)->update(['response' => ['secret' => 'TOPSECRET', 'token' => 'abc']]);

    $html = Livewire::actingAs($admin)
        ->test(ShowNotificationDelivery::class, ['notificationLog' => $data['log']->id])
        ->html();

    expect($html)->not->toContain('TOPSECRET')
        ->and($html)->not->toContain('"secret"')
        ->and($html)->not->toContain('Reintentar')
        ->and($html)->not->toContain('Cancelar entrega')
        ->and($html)->not->toContain('Reanudar');
});

it('enlaza desde historial A04 al detalle', function () {
    $admin = makeDetailAdmin();
    $recipient = User::factory()->create();
    $data = registerDetailLog($recipient, 'A05-link');

    Livewire::actingAs($admin)
        ->test(ManageNotificationDeliveries::class)
        ->assertSee(route('admin.notification-deliveries.show', $data['log']->id));
});

it('muestra pending y sending como estados independientes', function () {
    $admin = makeDetailAdmin();
    $recipient = User::factory()->create();
    $data = registerDetailLog($recipient, 'A05-states', 'pending');
    NotificationLogDelivery::whereKey($data['delivery']->id)->update(['status' => 'sending']);

    Livewire::actingAs($admin)
        ->test(ShowNotificationDelivery::class, ['notificationLog' => $data['log']->id])
        ->assertSee('En proceso')
        ->assertSee('Pendientes')
        ->assertSee('En proceso');
});
