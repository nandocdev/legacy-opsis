<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Providers;

use App\Modules\NotificationModule\Console\Commands\DispatchPendingDeliveriesCommand;
use App\Modules\NotificationModule\Listeners\Operations\NotifyAttendanceIncidentListener;
use App\Modules\NotificationModule\Listeners\Operations\NotifyOperationalAlertListener;
use App\Modules\NotificationModule\Listeners\Wfm\NotifyLeaveRequestCreatedListener;
use App\Modules\NotificationModule\Listeners\Wfm\NotifyLeaveRequestDecisionListener;
use App\Modules\NotificationModule\Listeners\Wfm\NotifySchedulePublishedListener;
use App\Modules\NotificationModule\Listeners\Wfm\NotifyShiftSwapListener;
use App\Modules\NotificationModule\Listeners\Workflows\NotifyWorkflowSubmittedListener;
use App\Modules\NotificationModule\Livewire\Admin\ManageChannelAccounts;
use App\Modules\NotificationModule\Livewire\Admin\ManageNotificationDeliveries;
use App\Modules\NotificationModule\Livewire\Admin\ShowNotificationDelivery;
use App\Modules\NotificationModule\Livewire\ManageWebexLink;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Modules\NotificationModule\Services\WebexNotificationChannel;
use App\Modules\WorkflowsModule\Events\WorkflowSubmitted;
use App\Modules\OperationsModule\Events\AlertTriggered;
use App\Modules\OperationsModule\Events\AttendanceIncidentRegistered;
use App\Modules\WfmModule\Events\LeaveRequestCreated;
use App\Modules\WfmModule\Events\LeaveRequestDecision;
use App\Modules\WfmModule\Events\ShiftSwapApproved;
use App\Modules\WfmModule\Events\ShiftSwapRequested;
use App\Modules\WfmModule\Events\WeeklySchedulePublished;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * NotificationModule: registro del módulo (NTF-003/004/006/011/019/020..027).
 *
 * Canon OPSIS: sin mergeConfigFrom (config/*.php raíz autocargados).
 * Listeners de eventos compartidos/módulos se registran aquí para mantener la
 * dependencia unidireccional (origen → Shared/Evento → NotificationModule).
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
            Livewire::component('notifications.admin.manage-channel-accounts', ManageChannelAccounts::class);
            Livewire::component('notifications.admin.manage-notification-deliveries', ManageNotificationDeliveries::class);
            Livewire::component('notifications.admin.show-notification-delivery', ShowNotificationDelivery::class);
        }

        $this->registerEventListeners();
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

    protected function registerEventListeners(): void
    {
        // NTF-020/021 — WFM Leave
        Event::listen(LeaveRequestCreated::class, NotifyLeaveRequestCreatedListener::class);
        Event::listen(LeaveRequestDecision::class, NotifyLeaveRequestDecisionListener::class);

        // NTF-022/023 — WFM Shift Swap
        Event::listen(ShiftSwapRequested::class, [NotifyShiftSwapListener::class, 'handleShiftSwapRequested']);
        Event::listen(ShiftSwapApproved::class, [NotifyShiftSwapListener::class, 'handleShiftSwapApproved']);

        // NTF-024 — WFM Schedule
        Event::listen(WeeklySchedulePublished::class, NotifySchedulePublishedListener::class);

        // NTF-025/026 — Operations
        Event::listen(AttendanceIncidentRegistered::class, NotifyAttendanceIncidentListener::class);
        Event::listen(AlertTriggered::class, NotifyOperationalAlertListener::class);

        // NTF-027 — Workflows
        Event::listen(WorkflowSubmitted::class, NotifyWorkflowSubmittedListener::class);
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
