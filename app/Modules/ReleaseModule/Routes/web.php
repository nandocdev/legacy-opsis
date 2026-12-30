<?php

declare(strict_types=1);

use App\Modules\ReleaseModule\Livewire\Admin\ManageReleases;
use App\Modules\ReleaseModule\Livewire\ReleaseHistory;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('about/releases', ReleaseHistory::class)
        ->name('releases.history');

    Route::get('admin/releases', ManageReleases::class)
        ->name('admin.releases')
        ->can('admin.system');
});
