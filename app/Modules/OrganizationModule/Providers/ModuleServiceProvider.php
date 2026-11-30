<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Providers;

use App\Modules\OrganizationModule\Console\Commands\NormalizeOrganizationalDataCommand;
use App\Modules\OrganizationModule\Livewire\CreateDepartment;
use App\Modules\OrganizationModule\Livewire\CreateDirectorate;
use App\Modules\OrganizationModule\Livewire\CreatePosition;
use App\Modules\OrganizationModule\Livewire\EditDepartment;
use App\Modules\OrganizationModule\Livewire\EditDirectorate;
use App\Modules\OrganizationModule\Livewire\EditPosition;
use App\Modules\OrganizationModule\Livewire\ListDepartments;
use App\Modules\OrganizationModule\Livewire\ListDirectorates;
use App\Modules\OrganizationModule\Livewire\ListPositions;
use App\Modules\OrganizationModule\Livewire\OrganizationalUnitDetail;
use App\Modules\OrganizationModule\Livewire\OrganizationStructure;
use App\Modules\OrganizationModule\Livewire\ShowDepartment;
use App\Modules\OrganizationModule\Livewire\ShowDirectorate;
use App\Modules\OrganizationModule\Livewire\ShowPosition;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\OrganizationModule\Observers\DepartmentObserver;
use App\Modules\OrganizationModule\Observers\DirectorateObserver;
use App\Modules\OrganizationModule\Observers\PositionObserver;
use App\Modules\OrganizationModule\Policies\DepartmentPolicy;
use App\Modules\OrganizationModule\Policies\DirectoratePolicy;
use App\Modules\OrganizationModule\Policies\OrganizationalUnitPolicy;
use App\Modules\OrganizationModule\Policies\OrganizationalUnitResponsibilityPolicy;
use App\Modules\OrganizationModule\Policies\PositionPolicy;
use App\Modules\OrganizationModule\Services\OrganizationalStructureQueryService;
use App\Modules\OrganizationModule\Services\OrganizationalUnitLookupService;
use App\Modules\OrganizationModule\Services\OrganizationalUnitResponsibilityQueryService;
use App\Modules\OrganizationModule\Services\PositionCatalogQueryService;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use App\Shared\Contracts\Organization\PositionCatalogQueryInterface;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider;
use Livewire\Livewire;

class ModuleServiceProvider extends AuthServiceProvider
{
    protected $policies = [
        Directorate::class => DirectoratePolicy::class,
        Department::class => DepartmentPolicy::class,
        Position::class => PositionPolicy::class,
        OrganizationalUnit::class => OrganizationalUnitPolicy::class,
        OrganizationalUnitResponsibility::class => OrganizationalUnitResponsibilityPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../Resources/Views', 'organization');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Livewire::component('organization.list-directorates', ListDirectorates::class);
        Livewire::component('organization.create-directorate', CreateDirectorate::class);
        Livewire::component('organization.show-directorate', ShowDirectorate::class);
        Livewire::component('organization.edit-directorate', EditDirectorate::class);
        Livewire::component('organization.list-departments', ListDepartments::class);
        Livewire::component('organization.create-department', CreateDepartment::class);
        Livewire::component('organization.show-department', ShowDepartment::class);
        Livewire::component('organization.edit-department', EditDepartment::class);
        Livewire::component('organization.list-positions', ListPositions::class);
        Livewire::component('organization.create-position', CreatePosition::class);
        Livewire::component('organization.show-position', ShowPosition::class);
        Livewire::component('organization.edit-position', EditPosition::class);
        Livewire::component('organization.structure', OrganizationStructure::class);
        Livewire::component('organization.unit-detail', OrganizationalUnitDetail::class);

        Directorate::observe(DirectorateObserver::class);
        Department::observe(DepartmentObserver::class);
        Position::observe(PositionObserver::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                NormalizeOrganizationalDataCommand::class,
            ]);
        }
    }

    public function register(): void
    {
        $this->app->bind(OrganizationalStructureQueryInterface::class, OrganizationalStructureQueryService::class);
        $this->app->bind(OrganizationalUnitLookupInterface::class, OrganizationalUnitLookupService::class);
        $this->app->bind(OrganizationalUnitResponsibilityQueryInterface::class, OrganizationalUnitResponsibilityQueryService::class);
        $this->app->bind(PositionCatalogQueryInterface::class, PositionCatalogQueryService::class);
    }
}
