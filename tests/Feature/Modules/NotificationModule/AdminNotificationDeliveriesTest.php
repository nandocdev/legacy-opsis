<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Livewire\Admin\ManageNotificationDeliveries;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Shared\Enums\NotificationType;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function makeDeliveriesAdmin(): User
{
    $user = User::factory()->create();
    Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

function registerLog(User $recipient, NotificationType $type, string $key, string $severity = 'info', string $channel = 'webex'): array
{
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => $type->value,
        'source_module' => 'wfm',
        'event_type' => $type->value,
        'event_key' => $key,
        'severity' => $severity,
        'references' => ['userIds' => [$recipient->id]],
        'channels' => [$channel],
    ]));

    return ['log' => $result->log, 'delivery' => $result->deliveries->first()];
}

it('requiere permiso admin.system para historial de entregas', function () {
    $this->get(route('admin.notification-deliveries'))->assertRedirect();
    $this->actingAs(User::factory()->create())->get(route('admin.notification-deliveries'))->assertForbidden();
});

it('muestra historial e indicadores filtrados', function () {
    $admin = makeDeliveriesAdmin();
    $u1 = User::factory()->create(['name' => 'Ana Destino', 'email' => 'ana@example.test']);
    $u2 = User::factory()->create(['name' => 'Beto Destino', 'email' => 'beto@example.test']);

    $a = registerLog($u1, NotificationType::LeaveRequestCreated, 'A04-1', 'info');
    $b = registerLog($u2, NotificationType::AttendanceIncident, 'A04-2', 'warning');
    NotificationLogDelivery::whereKey($b['delivery']->id)->update(['status' => 'failed', 'last_error' => 'boom']);

    Livewire::actingAs($admin)
        ->test(ManageNotificationDeliveries::class)
        ->assertSee('Historial de entregas')
        ->assertSee('Ana Destino')
        ->assertSee('Beto Destino')
        ->assertSee('Notificaciones')
        ->set('deliveryStatus', 'failed')
        ->assertSee('Beto Destino')
        ->assertDontSee('Ana Destino')
        ->set('deliveryStatus', '')
        ->set('recipient', 'ana@')
        ->assertSee('Ana Destino')
        ->assertDontSee('Beto Destino')
        ->set('recipient', '')
        ->set('severity', 'warning')
        ->assertSee('Beto Destino')
        ->assertDontSee('Ana Destino');
});

it('calcula KPIs sobre el conjunto filtrado', function () {
    $admin = makeDeliveriesAdmin();
    $u = User::factory()->create();
    $ok = registerLog($u, NotificationType::LeaveRequestCreated, 'A04-k1', 'info');
    $fail = registerLog($u, NotificationType::LeaveRequestCreated, 'A04-k2', 'info');
    NotificationLogDelivery::whereKey($fail['delivery']->id)->update(['status' => 'failed']);

    Livewire::actingAs($admin)
        ->test(ManageNotificationDeliveries::class)
        ->assertViewHas('indicators', fn ($i) => $i['notifications'] === 2 && $i['failed'] === 1 && $i['pending'] === 1)
        ->set('deliveryStatus', 'failed')
        ->assertViewHas('indicators', fn ($i) => $i['notifications'] === 1 && $i['failed'] === 1 && $i['pending'] === 0);
});
