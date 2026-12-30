<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Providers;

use App\Modules\ReleaseModule\Livewire\Admin\ManageReleases;
use App\Modules\ReleaseModule\Livewire\ReleaseAnnouncementBanner;
use App\Modules\ReleaseModule\Livewire\ReleaseHistory;
use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use App\Modules\ReleaseModule\Policies\ReleaseAnnouncementPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
            $this->loadViewsFrom(__DIR__.'/../Resources/Views', 'releases');

            Livewire::component('releases.banner', ReleaseAnnouncementBanner::class);
            Livewire::component('releases.history', ReleaseHistory::class);
            Livewire::component('releases.admin.manage-releases', ManageReleases::class);
        }

        Gate::policy(ReleaseAnnouncement::class, ReleaseAnnouncementPolicy::class);
    }
}
