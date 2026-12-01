<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// NTF-003: Rutas base del NotificationModule (sin endpoints todavía).
// Las vistas Livewire/administración se añaden en NTF-028..032.

Route::middleware(['web', 'auth'])->prefix('notifications')->name('notifications.')->group(function (): void {
    //
});
