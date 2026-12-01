<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Providers;

use App\Modules\NotificationModule\Console\Commands\DispatchPendingDeliveriesCommand;
use App\Modules\NotificationModule\Listeners\Wfm\NotifyLeaveRequestCreatedListener;
use App\Modules\NotificationModule\Livewire\ManageWebexLink;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Modules\NotificationModule\Services\WebexNotificationChannel;
use App\Shared\Events\LeaveRequestCreated;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * NotificationModule: registro del módulo (NTF-003/004/006/011/019/020).
 *
 * Canon OPSIS: sin mergeConfigFrom (config/*.php raíz autocargados).
 * Listeners de eventos compartidos se registran aquí para no tocar WfmModule.
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        if (file_exists(__DIR__.'/../Routes/webhooks.php')) {
            $this->loadRoutesFrom(__DIR__.'/../Routes/webhooks.php');
        }

        if (file_exists(__DIR__.'/../Routes/web.php')) {
            Route::middleware('web')->group(__DIR__.'/../Routes/web.php');
        }

        if (is_dir(__DIR__.'/../Resources/Views')) {
            $this->loadViewsFrom(__DIR__.'/../Resources/Views', 'notifications');

            Livewire::component('notifications.manage-webex-link', ManageWebexLink::class);
        }

        Event::listen(LeaveRequestCreated::class, NotifyLeaveRequestCreatedListener::class);

        $this->registerCommands();
    }

    public function register(): void
    {
        $this->app->singleton(NotificationChannelRegistry::class, function () {
            $registry = new NotificationChannelRegistry;
            $registry->register('webex', WebexNotificationChannel::class);

            return $registry;
        });
    }

    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                DispatchPendingDeliveriesCommand::class,
            ]);
        }
    }
}
