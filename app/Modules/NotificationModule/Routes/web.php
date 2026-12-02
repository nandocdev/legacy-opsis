<?php

declare(strict_types=1);

use App\Modules\NotificationModule\Livewire\Admin\ManageChannelAccounts;
use App\Modules\NotificationModule\Livewire\Admin\ManageNotificationDeliveries;
use App\Modules\NotificationModule\Livewire\Admin\ShowNotificationDelivery;
use App\Modules\NotificationModule\Livewire\ManageWebexLink;
use Illuminate\Support\Facades\Route;

// NTF-003: Rutas base del NotificationModule.
// NTF-019: autogestión de vinculación Webex (autenticada).
// NTF-A03: administración de vinculaciones de canales.
// NTF-A04: historial administrativo de entregas.

Route::middleware(['web', 'auth'])->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('/webex-link', ManageWebexLink::class)->name('webex-link');
});

Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('admin/notification-channel-accounts', ManageChannelAccounts::class)
        ->name('admin.notification-channel-accounts')
        ->can('admin.system');

    Route::get('admin/notification-deliveries', ManageNotificationDeliveries::class)
        ->name('admin.notification-deliveries')
        ->can('admin.system');

    Route::get('admin/notification-deliveries/{notificationLog}', ShowNotificationDelivery::class)
        ->whereNumber('notificationLog')
        ->name('admin.notification-deliveries.show')
        ->can('admin.system');
});
