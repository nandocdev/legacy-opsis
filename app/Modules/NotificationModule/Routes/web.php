<?php

declare(strict_types=1);

use App\Modules\NotificationModule\Livewire\ManageWebexLink;
use Illuminate\Support\Facades\Route;

// NTF-003: Rutas base del NotificationModule.
// NTF-019: autogestión de vinculación Webex (autenticada).
// Las vistas administrativas se añaden en NTF-028..032.

Route::middleware(['web', 'auth'])->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('/webex-link', ManageWebexLink::class)->name('webex-link');
});
