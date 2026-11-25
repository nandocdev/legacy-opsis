<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Actions\SyncCsqRealtimeStatsAction;
use App\Modules\ConnectModule\Actions\SyncCuicDataAction;
use App\Modules\ConnectModule\Actions\SyncFinesseAgentStatesAction;
use Illuminate\Support\Facades\Cache;

it('omite la sincronización de estados si el candado está tomado', function () {
    $lock = Cache::lock(SyncFinesseAgentStatesAction::LOCK_KEY, 60);
    expect($lock->get())->toBeTrue();

    $result = app(SyncFinesseAgentStatesAction::class)->execute();

    expect($result)->toMatchArray(['success' => 0, 'error' => 0, 'skipped' => 1]);

    $lock->release();
});

it('omite la sincronización CSQ si el candado está tomado', function () {
    $lock = Cache::lock(SyncCsqRealtimeStatsAction::LOCK_KEY, 60);
    expect($lock->get())->toBeTrue();

    expect(app(SyncCsqRealtimeStatsAction::class)->execute())->toBe(0);

    $lock->release();
});

it('omite el ETL incremental mientras hay un backfill en curso', function () {
    Cache::put(SyncCuicDataAction::BACKFILL_FLAG_KEY, true, 600);

    $this->artisan('cuic:sync')
        ->expectsOutputToContain('Backfill histórico de CUIC en curso')
        ->assertSuccessful();
});
