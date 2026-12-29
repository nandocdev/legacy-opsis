<?php

declare(strict_types=1);

use App\Modules\AnalyticsModule\Models\ForecastGroup;
use App\Modules\AnalyticsModule\Models\ForecastVersion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

function forecastWorkerEnv(): array
{
    return [
        'APP_ENV' => 'testing',
        'APP_DEBUG' => 'false',
        'DB_CONNECTION' => 'pgsql',
        'DB_HOST' => (string) config('database.connections.pgsql.host'),
        'DB_PORT' => (string) config('database.connections.pgsql.port'),
        'DB_DATABASE' => (string) config('database.connections.pgsql.database'),
        'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
        'DB_PASSWORD' => (string) config('database.connections.pgsql.password'),
        'CACHE_STORE' => 'array',
        'QUEUE_CONNECTION' => 'sync',
        'SESSION_DRIVER' => 'array',
    ];
}

it('impide grupos forecast duplicados con la misma clave incluyendo reference_id null', function () {
    ForecastGroup::create([
        'name' => 'Grupo Único',
        'group_type' => 'queue',
        'reference_id' => 'ref-1',
        'is_active' => true,
    ]);

    try {
        ForecastGroup::create([
            'name' => 'Grupo Duplicado',
            'group_type' => 'queue',
            'reference_id' => 'ref-1',
            'is_active' => true,
        ]);
        $this->fail('Se esperaba violación del UNIQUE de forecast_groups.');
    } catch (UniqueConstraintViolationException $exception) {
        expect($exception->getMessage())->toContain('forecast_groups_group_type_reference_id_unique');
    }

    DB::rollBack();
    DB::beginTransaction();

    ForecastGroup::create([
        'name' => 'Grupo Null',
        'group_type' => 'channel',
        'reference_id' => null,
        'is_active' => true,
    ]);

    try {
        ForecastGroup::create([
            'name' => 'Grupo Null Duplicado',
            'group_type' => 'channel',
            'reference_id' => null,
            'is_active' => true,
        ]);
        $this->fail('Se esperaba violación del UNIQUE con reference_id NULL.');
    } catch (UniqueConstraintViolationException $exception) {
        expect($exception->getMessage())->toContain('forecast_groups_group_type_reference_id_unique');
    }

    DB::rollBack();
    DB::beginTransaction();
});

it('consolida grupos forecast duplicados históricos antes de crear el índice único', function () {
    DB::statement('DROP INDEX IF EXISTS forecast_groups_group_type_reference_id_unique');

    $firstId = (string) Str::ulid();
    $secondId = (string) Str::ulid();
    $versionFirstId = (string) Str::ulid();
    $versionSecondId = (string) Str::ulid();
    $createdAt = now()->subMinute();

    DB::table('forecast_groups')->insert([
        [
            'id' => $firstId,
            'name' => 'Grupo Legacy A',
            'group_type' => 'queue',
            'reference_id' => 'legacy-ref',
            'is_active' => true,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ],
        [
            'id' => $secondId,
            'name' => 'Grupo Legacy B',
            'group_type' => 'queue',
            'reference_id' => 'legacy-ref',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    DB::table('forecast_versions')->insert([
        [
            'id' => $versionFirstId,
            'forecast_group_id' => $firstId,
            'version_number' => 1,
            'name' => 'V1',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'id' => $versionSecondId,
            'forecast_group_id' => $secondId,
            'version_number' => 1,
            'name' => 'V1 dup',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $migration = require app_path('Modules/AnalyticsModule/Database/Migrations/2026_12_29_130100_add_unique_group_type_reference_to_forecast_groups.php');
    $migration->up();

    $groups = DB::table('forecast_groups')->where('group_type', 'queue')->where('reference_id', 'legacy-ref')->get();
    $versions = DB::table('forecast_versions')->whereIn('id', [$versionFirstId, $versionSecondId])->orderBy('version_number')->get();

    expect($groups)->toHaveCount(1)
        ->and($groups->first()->id)->toBe($firstId)
        ->and($versions)->toHaveCount(2)
        ->and($versions->pluck('version_number')->map(fn ($v) => (int) $v)->all())->toBe([1, 2])
        ->and($versions->pluck('forecast_group_id')->unique()->all())->toBe([$firstId])
        ->and(DB::table('pg_indexes')
            ->where('tablename', 'forecast_groups')
            ->where('indexname', 'forecast_groups_group_type_reference_id_unique')
            ->exists())->toBeTrue();
});

it('evita grupos y versiones duplicadas con creación concurrente real', function () {
    $referenceId = 'concurrent-'.Str::uuid();
    $tempDir = sys_get_temp_dir().'/opsis-forecast-concurrency-'.Str::uuid();
    mkdir($tempDir, 0700, true);

    $readyOne = $tempDir.'/ready-1';
    $readyTwo = $tempDir.'/ready-2';
    $go = $tempDir.'/go';
    $worker = base_path('tests/Support/concurrent_forecast_worker.php');
    $env = forecastWorkerEnv();

    $payloads = [
        json_encode([
            'group_name' => 'Grupo Concurrente',
            'group_type' => 'queue',
            'reference_id' => $referenceId,
            'version_name' => 'Versión A',
        ], JSON_THROW_ON_ERROR),
        json_encode([
            'group_name' => 'Grupo Concurrente',
            'group_type' => 'queue',
            'reference_id' => $referenceId,
            'version_name' => 'Versión B',
        ], JSON_THROW_ON_ERROR),
    ];

    $processOne = new Process([PHP_BINARY, $worker, $payloads[0], $readyOne, $go], base_path(), $env);
    $processTwo = new Process([PHP_BINARY, $worker, $payloads[1], $readyTwo, $go], base_path(), $env);
    $processOne->setTimeout(15);
    $processTwo->setTimeout(15);

    try {
        $processOne->start();
        $processTwo->start();

        $deadline = microtime(true) + 10;
        while ((! file_exists($readyOne) || ! file_exists($readyTwo)) && microtime(true) < $deadline) {
            usleep(10000);
        }

        expect(file_exists($readyOne) && file_exists($readyTwo))->toBeTrue();

        touch($go);

        $processOne->wait();
        $processTwo->wait();

        expect($processOne->isSuccessful())->toBeTrue($processOne->getErrorOutput())
            ->and($processTwo->isSuccessful())->toBeTrue($processTwo->getErrorOutput());

        $resultOne = json_decode(trim($processOne->getOutput()), true, flags: JSON_THROW_ON_ERROR);
        $resultTwo = json_decode(trim($processTwo->getOutput()), true, flags: JSON_THROW_ON_ERROR);

        $groups = ForecastGroup::where('group_type', 'queue')->where('reference_id', $referenceId)->get();
        $versions = ForecastVersion::where('forecast_group_id', $groups->first()->id)->orderBy('version_number')->get();

        expect($groups)->toHaveCount(1)
            ->and($resultOne['group_id'])->toBe($resultTwo['group_id'])
            ->and($resultOne['version_id'])->not->toBe($resultTwo['version_id'])
            ->and($versions)->toHaveCount(2)
            ->and($versions->pluck('version_number')->map(fn ($v) => (int) $v)->all())->toBe([1, 2]);
    } finally {
        if ($processOne->isRunning()) {
            $processOne->stop(1);
        }

        if ($processTwo->isRunning()) {
            $processTwo->stop(1);
        }

        foreach ([$readyOne, $readyTwo, $go] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        if (is_dir($tempDir)) {
            rmdir($tempDir);
        }

        $groupIds = DB::table('forecast_groups')
            ->where('group_type', 'queue')
            ->where('reference_id', $referenceId)
            ->pluck('id');

        $versionIds = DB::table('forecast_versions')->whereIn('forecast_group_id', $groupIds)->pluck('id');
        $scenarioIds = DB::table('forecast_scenarios')->whereIn('forecast_version_id', $versionIds)->pluck('id');

        DB::table('forecast_intervals')->whereIn('forecast_scenario_id', $scenarioIds)->delete();
        DB::table('forecast_scenarios')->whereIn('id', $scenarioIds)->delete();
        DB::table('forecast_versions')->whereIn('id', $versionIds)->delete();
        DB::table('forecast_groups')->whereIn('id', $groupIds)->delete();
        DB::commit();
        DB::beginTransaction();
    }
});
