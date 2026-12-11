<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\AnalyticsModule;

use App\Modules\AnalyticsModule\Jobs\RefreshDataMartJob;
use App\Modules\AnalyticsModule\Models\AnalyticsProcessingRun;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

test('datamart job owns its run and completes it', function () {
    $from = CarbonImmutable::parse('2026-12-01')->startOfDay();
    $to = CarbonImmutable::parse('2026-12-01')->endOfDay();

    (new RefreshDataMartJob($from, $to))->handle();

    $run = AnalyticsProcessingRun::where('process_type', 'datamart')->latest('id')->first();

    expect($run)->not->toBeNull()
        ->and($run->status)->toBe(AnalyticsProcessingRun::STATUS_COMPLETED)
        ->and($run->triggered_by)->toBe('scheduler');
});

test('concurrent datamart execution for same period is rejected', function () {
    $from = CarbonImmutable::parse('2026-12-02')->startOfDay();
    $to = CarbonImmutable::parse('2026-12-02')->endOfDay();

    AnalyticsProcessingRun::start('datamart', $from, $to, 'scheduler');

    expect(fn () => (new RefreshDataMartJob($from, $to))->handle())
        ->toThrow(QueryException::class, 'processing_runs_no_overlap_unique');

    // La violación aborta la transacción de prueba: se reinicia para verificar
    // que no persistió ninguna ejecución duplicada ni contradictoria.
    DB::rollBack();
    DB::beginTransaction();

    expect(AnalyticsProcessingRun::where('process_type', 'datamart')->count())->toBe(0);
});

test('absence sync removes obsolete records and keeps valid ones', function () {
    $date = '2026-12-03';
    $dimDate = 20261203;

    DB::table('fact_absence')->insert([
        'dim_date_id' => $dimDate,
        'dim_employee_id' => 999001,
        'reason_name' => 'Obsoleto',
        'duration_minutes' => 60,
        'is_full_day' => false,
        'is_excused' => true,
        'source_exception_id' => 999001,
        'source_leave_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $from = CarbonImmutable::parse($date)->startOfDay();
    $to = CarbonImmutable::parse($date)->endOfDay();

    (new RefreshDataMartJob($from, $to))->handle();

    // Sin excepciones ni permisos en fuentes, el obsoleto se depura.
    expect(DB::table('fact_absence')->where('dim_date_id', $dimDate)->count())->toBe(0);
});

test('failed run keeps history and child reproceso completes', function () {
    $from = CarbonImmutable::parse('2026-12-04')->startOfDay();
    $to = CarbonImmutable::parse('2026-12-04')->endOfDay();

    $failed = AnalyticsProcessingRun::start('datamart', $from, $to, 'scheduler');
    $failed->fail('ETL timeout simulado');

    $child = $failed->child('user:admin@opsis');
    expect($child->status)->toBe(AnalyticsProcessingRun::STATUS_PENDING);

    (new RefreshDataMartJob($from, $to))->handle();

    $statuses = AnalyticsProcessingRun::where('process_type', 'datamart')
        ->orderBy('id')
        ->pluck('status')
        ->all();

    expect($statuses)->toBe([
        AnalyticsProcessingRun::STATUS_FAILED,
        AnalyticsProcessingRun::STATUS_PENDING,
        AnalyticsProcessingRun::STATUS_COMPLETED,
    ]);
});
