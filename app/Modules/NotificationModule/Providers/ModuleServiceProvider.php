<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * NTF-003: Scaffolding base del NotificationModule.
 *
 * Alcance exclusivo: registro del módulo sin lógica de negocio.
 * Sin migraciones, canales, jobs, listeners ni vistas (tareas posteriores).
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (file_exists(__DIR__.'/../Routes/web.php')) {
            Route::middleware('web')->group(__DIR__.'/../Routes/web.php');
        }

        if (is_dir(__DIR__.'/../Resources/Views')) {
            $this->loadViewsFrom(__DIR__.'/../Resources/Views', 'notifications');
        }
    }

    public function register(): void
    {
        //
    }
}
