<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\AnalyticsModule;

use App\Modules\AnalyticsModule\Actions\CalculateDailyKpisAction;
use App\Modules\AnalyticsModule\Models\AnalyticsProcessingRun;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('processing run lifecycle completes with duration', function () {
    $run = AnalyticsProcessingRun::start('daily-kpis', CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-01'), 'command');

    expect($run->status)->toBe(AnalyticsProcessingRun::STATUS_RUNNING)
        ->and($run->started_at)->not->toBeNull();

    $run->finish(['records_read' => 10, 'records_created' => 5]);

    expect($run->status)->toBe(AnalyticsProcessingRun::STATUS_COMPLETED)
        ->and($run->finished_at)->not->toBeNull()
        ->and($run->duration_ms)->not->toBeNull();
});

test('partial unique index rejects concurrent running execution', function () {
    $from = CarbonImmutable::parse('2026-12-02');
    $to = CarbonImmutable::parse('2026-12-02');

    AnalyticsProcessingRun::start('datamart', $from, $to, 'scheduler');

    expect(fn () => AnalyticsProcessingRun::start('datamart', $from, $to, 'scheduler'))
        ->toThrow(QueryException::class);
});

test('history is preserved across completed runs of same period', function () {
    $from = CarbonImmutable::parse('2026-12-03');
    $to = CarbonImmutable::parse('2026-12-03');

    AnalyticsProcessingRun::start('datamart', $from, $to, 'scheduler')->finish();

    $second = AnalyticsProcessingRun::start('datamart', $from, $to, 'command');
    $second->finish();

    expect(AnalyticsProcessingRun::where('process_type', 'datamart')->count())->toBe(2);
});

test('failed run records error and reproceso links child', function () {
    $run = AnalyticsProcessingRun::start('daily-kpis', CarbonImmutable::parse('2026-12-04'), CarbonImmutable::parse('2026-12-04'), 'scheduler');
    $run->fail('ETL timeout');

    expect($run->status)->toBe(AnalyticsProcessingRun::STATUS_FAILED)
        ->and($run->error_count)->toBe(1);

    $child = $run->child('user:admin@opsis');

    expect($child->parent_run_id)->toBe($run->id)
        ->and($child->status)->toBe(AnalyticsProcessingRun::STATUS_PENDING);
});

test('daily kpis action owns standalone run and reuses provided run', function () {
    $date = CarbonImmutable::parse('2026-12-05');

    app(CalculateDailyKpisAction::class)->execute($date);

    $own = AnalyticsProcessingRun::where('process_type', 'daily-kpis')->latest('id')->first();
    expect($own)->not->toBeNull()
        ->and($own->status)->toBe(AnalyticsProcessingRun::STATUS_COMPLETED)
        ->and($own->triggered_by)->toBe('scheduler');

    $provided = AnalyticsProcessingRun::start('datamart', $date->copy()->startOfDay(), $date->copy()->endOfDay(), 'scheduler');
    app(CalculateDailyKpisAction::class)->execute($date, $provided);

    expect(AnalyticsProcessingRun::where('process_type', 'daily-kpis')->count())->toBe(1)
        ->and($provided->fresh()->parameters)->toHaveKey('daily_kpis');
});
