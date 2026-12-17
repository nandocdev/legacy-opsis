<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\NotificationConfig;
use App\Shared\Enums\NotificationType;
use App\Shared\Services\NotificationConfigService;

it('cubre todos los NotificationType en NotificationConfigService', function () {
    $service = app(NotificationConfigService::class);

    foreach (NotificationType::cases() as $type) {
        expect($service->defaultLabel($type))->toBeString()->not->toBeEmpty();
        expect($service->defaultDescription($type))->toBeString()->not->toBeEmpty();
        $metadata = $service->metadata($type);
        expect($metadata->code)->toBe($type->value);
        expect($metadata->category)->toBeString()->not->toBeEmpty();
        expect($metadata->suggestedSeverity)->toBeIn(['info', 'warning', 'critical']);
        expect($metadata->mandatory)->toBeBool();
        expect($metadata->available)->toBeTrue();
    }
});

it('seed de notification_configs cubre todos los casos y no reactiva deshabilitados', function () {
    // Config deshabilitada existente: el seed no debe reactivarla.
    NotificationConfig::query()->updateOrCreate(
        ['event_type' => NotificationType::LeaveRequestCreated->value],
        [
            'label' => 'Custom',
            'channels' => ['database'],
            'recipient_type' => 'manager',
            'is_enabled' => false,
        ],
    );

    $this->artisan('notifications:seed-configs')->assertExitCode(0);

    foreach (NotificationType::cases() as $type) {
        expect(NotificationConfig::query()->where('event_type', $type->value)->exists())->toBeTrue();
    }

    $leave = NotificationConfig::query()->where('event_type', NotificationType::LeaveRequestCreated->value)->firstOrFail();
    expect($leave->is_enabled)->toBeFalse();
});
