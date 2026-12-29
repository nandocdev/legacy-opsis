<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Actions\SyncCsqRealtimeStatsAction;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CsqRealtimeStat;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config()->set('contact-center.cuic.base_url', 'https://cuic.test');
    config()->set('contact-center.cuic.username', 'user');
    config()->set('contact-center.cuic.password', 'secret');
    config()->set('contact-center.cuic.verify_ssl', false);
    config()->set('contact-center.cuic.reports.voice_csq_summary.id', 'test-report-id');
});

it('mapea SLA short/long desde sus campos reales y omite filas sin CSQ', function () {
    CallQueue::create([
        'name' => 'QUEUE_A',
        'is_active' => true,
        'finesse_queue_id' => 7,
    ]);

    $validRow = [
        'VoiceIAQStats' => [
            'esdName' => 'QUEUE_A',
            'nWaitingContacts' => 3,
            'longestWaitDuration' => 1500,
            'nResourcesLoggedIn' => 10,
            'nInSessionResources' => 2,
            'nAvailResources' => 6,
            'nUnavailResources' => 2,
            'nWorkResources' => 0,
            'nSelectedResources' => 0,
            'nSLAPercentageHighThreshold' => 90,
            'nSLAPercentageLowThreshold' => 80,
            'nAbandonedContacts' => 4,
            'nHandledContacts' => 20,
            'nTotalContacts' => 24,
        ],
    ];

    $rowWithoutCsq = [
        'VoiceIAQStats' => [
            'nWaitingContacts' => 99,
            'nSLAPercentageHighThreshold' => 10,
            'nSLAPercentageLowThreshold' => 5,
        ],
    ];

    Http::fake([
        'https://cuic.test/*' => Http::response([
            'data' => json_encode([[$validRow, $rowWithoutCsq]]),
        ]),
    ]);

    $synced = app(SyncCsqRealtimeStatsAction::class)->execute();

    expect($synced)->toBe(1)
        ->and(CsqRealtimeStat::count())->toBe(1)
        ->and(CsqRealtimeStat::where('csq_name', 'Unknown')->exists())->toBeFalse();

    $stat = CsqRealtimeStat::where('csq_name', 'QUEUE_A')->firstOrFail();

    expect((float) $stat->service_level_short_term)->toBe(90.0)
        ->and((float) $stat->service_level_long_term)->toBe(80.0)
        ->and((float) $stat->longest_call_in_queue)->toBe(1.5)
        ->and($stat->calls_waiting)->toBe(3);

    // Doble ejecución idempotente: el upsert por csq_name no duplica.
    $syncedAgain = app(SyncCsqRealtimeStatsAction::class)->execute();

    expect($syncedAgain)->toBe(1)
        ->and(CsqRealtimeStat::count())->toBe(1);
});
