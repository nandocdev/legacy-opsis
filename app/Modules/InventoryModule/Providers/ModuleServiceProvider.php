<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Providers;

use App\Modules\InventoryModule\Livewire\CreateAsset;
use App\Modules\InventoryModule\Livewire\CreateAssignment;
use App\Modules\InventoryModule\Livewire\CreateMaintenance;
use App\Modules\InventoryModule\Livewire\CreateTransfer;
use App\Modules\InventoryModule\Livewire\EditAsset;
use App\Modules\InventoryModule\Livewire\ListAssets;
use App\Modules\InventoryModule\Livewire\ListAssignments;
use App\Modules\InventoryModule\Livewire\ListMaintenances;
use App\Modules\InventoryModule\Livewire\ListTransfers;
use App\Modules\InventoryModule\Livewire\ReturnAsset;
use App\Modules\InventoryModule\Livewire\ShowAsset;
use App\Modules\InventoryModule\Livewire\ShowAssignment;
use App\Modules\InventoryModule\Livewire\ShowMaintenance;
use App\Modules\InventoryModule\Livewire\ShowTransfer;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\InventoryModule\Models\AssetBrand;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use App\Modules\InventoryModule\Models\AssetTransfer;
use App\Modules\InventoryModule\Observers\AssetAssignmentObserver;
use App\Modules\InventoryModule\Observers\AssetMaintenanceObserver;
use App\Modules\InventoryModule\Observers\AssetObserver;
use App\Modules\InventoryModule\Observers\AssetTransferObserver;
use App\Modules\InventoryModule\Policies\AssetCatalogPolicy;
use App\Modules\InventoryModule\Policies\AssetPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider;
use Livewire\Livewire;

class ModuleServiceProvider extends AuthServiceProvider
{
    protected $policies = [
        Asset::class => AssetPolicy::class,
        AssetCategory::class => AssetCatalogPolicy::class,
        AssetBrand::class => AssetCatalogPolicy::class,
        AssetLocation::class => AssetCatalogPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../Resources/Views', 'inventory');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Livewire::component('inventory.list-assets', ListAssets::class);
        Livewire::component('inventory.create-asset', CreateAsset::class);
        Livewire::component('inventory.show-asset', ShowAsset::class);
        Livewire::component('inventory.edit-asset', EditAsset::class);
        Livewire::component('inventory.list-assignments', ListAssignments::class);
        Livewire::component('inventory.create-assignment', CreateAssignment::class);
        Livewire::component('inventory.show-assignment', ShowAssignment::class);
        Livewire::component('inventory.return-asset', ReturnAsset::class);
        Livewire::component('inventory.list-transfers', ListTransfers::class);
        Livewire::component('inventory.create-transfer', CreateTransfer::class);
        Livewire::component('inventory.show-transfer', ShowTransfer::class);
        Livewire::component('inventory.list-maintenances', ListMaintenances::class);
        Livewire::component('inventory.create-maintenance', CreateMaintenance::class);
        Livewire::component('inventory.show-maintenance', ShowMaintenance::class);

        Asset::observe(AssetObserver::class);
        AssetAssignment::observe(AssetAssignmentObserver::class);
        AssetTransfer::observe(AssetTransferObserver::class);
        AssetMaintenance::observe(AssetMaintenanceObserver::class);
    }
}
