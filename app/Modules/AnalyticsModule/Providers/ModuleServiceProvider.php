<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Providers;

use App\Modules\AnalyticsModule\Console\Commands\CalculateDailyKpisCommand;
use App\Modules\AnalyticsModule\Listeners\SyncEmployeeSnapshotListener;
use App\Modules\PersonnelModule\Events\EmployeeOrganizationalAssignmentEnded;
use App\Modules\PersonnelModule\Events\EmployeeOrganizationalUnitAssigned;
use App\Modules\PersonnelModule\Events\EmployeeTransferred;
use App\Shared\Providers\AbstractModuleServiceProvider;
use Illuminate\Support\Facades\Event;

class ModuleServiceProvider extends AbstractModuleServiceProvider
{
    protected ?string $viewNamespace = 'analytics';

    public function boot(): void
    {
        parent::boot();

        Event::listen(EmployeeOrganizationalUnitAssigned::class, [SyncEmployeeSnapshotListener::class, 'handle']);
        Event::listen(EmployeeTransferred::class, [SyncEmployeeSnapshotListener::class, 'handle']);
        Event::listen(EmployeeOrganizationalAssignmentEnded::class, [SyncEmployeeSnapshotListener::class, 'handle']);

        if ($this->app->runningInConsole()) {
            $this->commands([
                CalculateDailyKpisCommand::class,
            ]);
        }
    }
}
