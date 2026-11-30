<?php

declare(strict_types=1);

use App\Modules\InventoryModule\Livewire\CreateAsset;
use App\Modules\InventoryModule\Livewire\CreateAssignment;
use App\Modules\InventoryModule\Livewire\CreateAudit;
use App\Modules\InventoryModule\Livewire\CreateMaintenance;
use App\Modules\InventoryModule\Livewire\CreateTransfer;
use App\Modules\InventoryModule\Livewire\EditAsset;
use App\Modules\InventoryModule\Livewire\ExecuteAudit;
use App\Modules\InventoryModule\Livewire\ListAssets;
use App\Modules\InventoryModule\Livewire\ListAssignments;
use App\Modules\InventoryModule\Livewire\ListAudits;
use App\Modules\InventoryModule\Livewire\ListMaintenances;
use App\Modules\InventoryModule\Livewire\ListTransfers;
use App\Modules\InventoryModule\Livewire\ReturnAsset;
use App\Modules\InventoryModule\Livewire\ShowAsset;
use App\Modules\InventoryModule\Livewire\ShowAssignment;
use App\Modules\InventoryModule\Livewire\ShowAudit;
use App\Modules\InventoryModule\Livewire\ShowMaintenance;
use App\Modules\InventoryModule\Livewire\ShowTransfer;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'inventory', 'as' => 'inventory.'], function () {
    Route::middleware(['web', 'auth'])->group(function () {
        Route::get('assets', ListAssets::class)->name('assets.index');
        Route::get('assets/create', CreateAsset::class)->name('assets.create');
        Route::get('assets/{asset}', ShowAsset::class)->name('assets.show');
        Route::get('assets/{asset}/edit', EditAsset::class)->name('assets.edit');

        Route::get('assignments', ListAssignments::class)->name('assignments.index');
        Route::get('assignments/create', CreateAssignment::class)->name('assignments.create');
        Route::get('assignments/return/{asset}', ReturnAsset::class)->name('assignments.return');
        Route::get('assignments/{assignment}', ShowAssignment::class)->name('assignments.show');

        Route::get('transfers', ListTransfers::class)->name('transfers.index');
        Route::get('transfers/create', CreateTransfer::class)->name('transfers.create');
        Route::get('transfers/{transfer}', ShowTransfer::class)->name('transfers.show');

        Route::get('maintenance', ListMaintenances::class)->name('maintenance.index');
        Route::get('maintenance/create', CreateMaintenance::class)->name('maintenance.create');
        Route::get('maintenance/{maintenance}', ShowMaintenance::class)->name('maintenance.show');

        Route::get('audits', ListAudits::class)->name('audits.index');
        Route::get('audits/create', CreateAudit::class)->name('audits.create');
        Route::get('audits/{audit}', ShowAudit::class)->name('audits.show');
        Route::get('audits/{audit}/execute', ExecuteAudit::class)->name('audits.execute');
    });
});
