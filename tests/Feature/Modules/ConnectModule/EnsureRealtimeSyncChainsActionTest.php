<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Actions\EnsureRealtimeSyncChainsAction;
use App\Modules\ConnectModule\Jobs\CiscoSync;
use App\Modules\ConnectModule\Jobs\CuicRealtimeSyncJob;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Cache::flush();
    Queue::fake();
    $this->travelTo(Carbon::parse('2026-11-25 10:00:00'));
});

it('siembra ambas cadenas cuando no hay heartbeat', function () {
    $seeded = app(EnsureRealtimeSyncChainsAction::class)->execute();

    expect($seeded)->toBe(['cisco', 'cuic-realtime']);
    Queue::assertPushed(CiscoSync::class, 1);
    Queue::assertPushed(CuicRealtimeSyncJob::class, 1);
});

it('no siembra cadenas que ya están vivas', function () {
    Cache::put(CiscoSync::HEARTBEAT_KEY, now()->toIso8601String(), CiscoSync::HEARTBEAT_TTL);
    Cache::put(CuicRealtimeSyncJob::HEARTBEAT_KEY, now()->toIso8601String(), CuicRealtimeSyncJob::HEARTBEAT_TTL);

    expect(app(EnsureRealtimeSyncChainsAction::class)->execute())->toBe([]);
    Queue::assertNothingPushed();
});

it('no siembra la cadena de estados fuera de la ventana realtime', function () {
    $this->travelTo(Carbon::parse('2026-11-25 23:00:00'));

    $seeded = app(EnsureRealtimeSyncChainsAction::class)->execute();

    expect($seeded)->toBe(['cuic-realtime']);
    Queue::assertNotPushed(CiscoSync::class);
    Queue::assertPushed(CuicRealtimeSyncJob::class);
});
