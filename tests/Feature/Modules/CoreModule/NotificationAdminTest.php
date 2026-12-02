<?php

declare(strict_types=1);

use App\Modules\CoreModule\Livewire\Admin\NotificationAdmin;
use App\Modules\CoreModule\Models\NotificationConfig;
use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Services\NotificationActivationPolicy;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Shared\DTOs\NotificationTypeMetadataDTO;
use App\Shared\Enums\NotificationType;
use App\Shared\Services\NotificationConfigService;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Fakes\FakeNotificationChannel;

function notificationAdminUser(): User
{
    $user = User::factory()->create();
    Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

it('requiere permiso admin.system para ver la administración de tipos', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.notifications'))
        ->assertForbidden();
});

it('muestra el catálogo completo con metadatos y alcance legacy', function () {
    $user = notificationAdminUser();

    Livewire::actingAs($user)
        ->test(NotificationAdmin::class)
        ->assertSee('Administración de Notificaciones')
        ->assertSee('config/notifications.php')
        ->assertSee('NotificationActivationPolicy')
        ->assertSee(NotificationType::LeaveRequestCreated->value)
        ->assertSee('Solicitudes de Permiso');
});

it('no permite deshabilitar tipos obligatorios en configuración legacy', function () {
    $user = notificationAdminUser();
    $service = app(NotificationConfigService::class);

    // Simula un tipo obligatorio para validar la restricción del mecanismo.
    $type = NotificationType::LeaveRequestCreated;
    $original = $service->isMandatory($type);

    // Forzamos obligatoriedad vía mock parcial del servicio en contenedor no es necesario;
    // validamos el comportamiento real: por defecto no hay obligatorios, entonces
    // probamos el guard directamente con un tipo marcado mediante override de config del catálogo.
    // En su lugar, comprobamos que el save respeta isMandatory() cuando es true.
    // Creamos un stub de servicio con obligatoriedad.
    $stub = new class($service) extends NotificationConfigService
    {
        public function __construct(private NotificationConfigService $inner)
        {
            $ref = new ReflectionProperty(NotificationConfigService::class, 'cachePolicy');
            parent::__construct($ref->getValue($inner));
        }

        public function __call($name, $args)
        {
            return $this->inner->$name(...$args);
        }

        public function isMandatory(NotificationType $type): bool
        {
            return $type === NotificationType::LeaveRequestCreated;
        }

        public function metadata(NotificationType $type): NotificationTypeMetadataDTO
        {
            $m = $this->inner->metadata($type);
            if ($type === NotificationType::LeaveRequestCreated) {
                return new NotificationTypeMetadataDTO($m->type, $m->code, $m->label, $m->description, $m->category, $m->suggestedSeverity, true, $m->available);
            }

            return $m;
        }

        public function getAllConfigs(): array
        {
            return $this->inner->getAllConfigs();
        }

        public function upsert(string $eventType, array $data): NotificationConfig
        {
            return $this->inner->upsert($eventType, $data);
        }

        public function catalog(): array
        {
            return array_map(fn ($t) => $this->metadata($t), NotificationType::cases());
        }
    };

    app()->instance(NotificationConfigService::class, $stub);

    Livewire::actingAs($user)
        ->test(NotificationAdmin::class)
        ->call('startEdit', NotificationType::LeaveRequestCreated->value)
        ->set('editIsEnabled', false)
        ->call('save')
        ->assertDispatched('toast-show');

    $config = $stub->getConfig(NotificationType::LeaveRequestCreated);
    expect($config)->not->toBeNull();
    expect($config->is_enabled)->toBeTrue();
});

it('cambiar configuración legacy no habilita ni deshabilita deliveries Webex de NM', function () {
    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => true]);

    $user = notificationAdminUser();
    $target = User::factory()->create();
    NotificationChannelAccount::create([
        'user_id' => $target->id,
        'channel' => 'webex',
        'external_user_id' => 'person-test',
        'external_email' => 'target@example.test',
        'is_verified' => true,
        'is_active' => true,
        'linked_at' => now(),
    ]);

    // Deshabilita en legacy notification_configs
    Livewire::actingAs($user)
        ->test(NotificationAdmin::class)
        ->call('startEdit', NotificationType::LeaveRequestCreated->value)
        ->set('editIsEnabled', false)
        ->set('editChannels', ['database'])
        ->call('save');

    // NM sigue registrando y procesando Webex normalmente
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'A01-'.uniqid(),
        'references' => ['userIds' => [$target->id]],
        'channels' => ['webex'],
    ]));

    $delivery = $result->deliveries->firstOrFail();
    expect($delivery->status)->toBe('pending');

    $fake = new FakeNotificationChannel(ChannelSendResult::success('ext-a01'));
    $registry = new NotificationChannelRegistry;
    $registry->register('webex', FakeNotificationChannel::class);
    app()->instance(NotificationChannelRegistry::class, $registry);
    app()->instance(FakeNotificationChannel::class, $fake);

    (new ProcessNotificationDeliveryJob($delivery->id))->handle($registry, app(NotificationActivationPolicy::class));

    expect($delivery->fresh()->status)->toBe('delivered');
    expect($fake->calls)->toHaveCount(1);
});
