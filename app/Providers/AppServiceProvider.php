<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\ConnectModule\Services\WebexService;
use Carbon\CarbonImmutable;
use Flux\FluxServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(WebexService::class);

        foreach (config('modules.enabled', []) as $provider) {
            if (class_exists($provider)) {
                $this->app->register($provider);
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register Flux components manually if not working through service provider
        if (class_exists('\Flux\FluxServiceProvider')) {
            app()->register(FluxServiceProvider::class);
        }

        View::addNamespace('pdf', resource_path('views/pdf'));

        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        if (app()->isProduction() && config('app.debug')) {
            config(['app.debug' => false]);
        }

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Model::preventLazyLoading(! app()->isProduction());

        Password::defaults(fn (): ?Password => Password::min(8));
    }
}
