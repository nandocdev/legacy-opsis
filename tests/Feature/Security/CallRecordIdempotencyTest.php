<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Actions\ImportUccxInboundAction;
use App\Modules\ConnectModule\Models\CallRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

function makeCallRecord(string $ciscoCallId, int $sequenceNumber = 0): CallRecord
{
    return CallRecord::create([
        'cisco_call_id' => $ciscoCallId,
        'sequence_number' => $sequenceNumber,
        'phone_number' => '6612-3456',
        'ivr_started_at' => CarbonImmutable::parse('2026-12-29T10:00:00Z'),
        'status' => 'pending_operator',
    ]);
}

it('impone unicidad de cisco_call_id a nivel de base de datos', function () {
    makeCallRecord('CISCO-UNIQUE-DB-1');

    try {
        makeCallRecord('CISCO-UNIQUE-DB-1', sequenceNumber: 1);
        $this->fail('Se esperaba violación del índice único de cisco_call_id.');
    } catch (UniqueConstraintViolationException $exception) {
        expect($exception->getMessage())->toContain('call_records_cisco_call_id_unique');
    }

    DB::rollBack();
    DB::beginTransaction();

    expect(CallRecord::where('cisco_call_id', 'CISCO-UNIQUE-DB-1')->count())->toBe(0);
});

it('resuelve duplicados históricos antes de crear el índice único', function () {
    Schema::table('call_records', function ($table): void {
        $table->dropUnique('call_records_cisco_call_id_unique');
    });

    $canonical = makeCallRecord('CISCO-LEGACY-DUP-1', sequenceNumber: 0);
    $duplicate = makeCallRecord('CISCO-LEGACY-DUP-1', sequenceNumber: 1);

    $migration = require app_path('Modules/ConnectModule/Database/Migrations/2026_12_29_085551_add_unique_cisco_call_id_to_call_records_table.php');
    $migration->up();

    expect($canonical->fresh()->cisco_call_id)->toBe('CISCO-LEGACY-DUP-1')
        ->and($duplicate->fresh()->cisco_call_id)->toBe('CISCO-LEGACY-DUP-1#dup-'.$duplicate->id)
        ->and(CallRecord::count())->toBe(2)
        ->and(DB::table('pg_indexes')
            ->where('tablename', 'call_records')
            ->where('indexname', 'call_records_cisco_call_id_unique')
            ->exists())->toBeTrue();
});

it('mantiene la importación UCCX compatible con la unicidad de cisco_call_id', function () {
    $file = tempnam(sys_get_temp_dir(), 'uccx-inbound-');
    $header = [
        'id_de_sesión',
        'n.º_de_secuencia',
        'hora_de_inicio',
        'hora_de_fin',
        'disposición_de_contacto',
        'csq_name',
        'nombre_del_agente',
        'n.º_del_autor',
        'n.º_de_destino',
        'número_llamado',
        'tiempo_de_conversación',
        'tiempo_de_timbre',
        'tiempo_de_trabajo',
        'tiempo_en_cola',
    ];

    $rows = [
        ['UCCX-DUP-1', '0', 'Wed Apr 15 00:15:27 EST 2026', 'Wed Apr 15 00:20:27 EST 2026', '1', '', '', '66123456', '12345678', '12345678', '30', '5', '10', '0'],
        ['UCCX-DUP-1', '1', 'Wed Apr 15 00:15:27 EST 2026', 'Wed Apr 15 00:25:27 EST 2026', '1', '', '', '66123456', '12345678', '12345678', '60', '5', '10', '15'],
    ];

    $handle = fopen($file, 'w');
    fputcsv($handle, $header);
    foreach ($rows as $row) {
        fputcsv($handle, $row);
    }
    fclose($handle);

    try {
        $imported = app(ImportUccxInboundAction::class)->execute($file);
        $importedAgain = app(ImportUccxInboundAction::class)->execute($file);
    } finally {
        unlink($file);
    }

    $record = CallRecord::where('cisco_call_id', 'UCCX-DUP-1')->first();

    expect($imported)->toBe(2)
        ->and($importedAgain)->toBe(2)
        ->and(CallRecord::where('cisco_call_id', 'UCCX-DUP-1')->count())->toBe(1)
        ->and($record)->not->toBeNull()
        ->and($record->sequence_number)->toBe(1)
        ->and($record->talk_time)->toBe(60)
        ->and($record->queue_time)->toBe(15);
});

it('mantiene idempotencia concurrente con dos solicitudes simultáneas', function () {
    $callId = 'CISCO-CONCURRENT-'.Str::uuid();
    $tempDir = sys_get_temp_dir().'/opsis-call-record-concurrency-'.Str::uuid();
    mkdir($tempDir, 0700, true);

    $readyOne = $tempDir.'/ready-1';
    $readyTwo = $tempDir.'/ready-2';
    $go = $tempDir.'/go';
    $worker = base_path('tests/Support/concurrent_call_record_worker.php');

    $payload = json_encode([
        'call_id' => $callId,
        'queue_name' => 'Cola Concurrente',
        'phone_number' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ], JSON_THROW_ON_ERROR);

    $env = [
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

    $processOne = new Process([PHP_BINARY, $worker, $payload, $readyOne, $go], base_path(), $env);
    $processTwo = new Process([PHP_BINARY, $worker, $payload, $readyTwo, $go], base_path(), $env);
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

        expect($resultOne['id'])->toBe($resultTwo['id'])
            ->and((int) $resultOne['created'] + (int) $resultTwo['created'])->toBe(1)
            ->and(CallRecord::where('cisco_call_id', $callId)->count())->toBe(1);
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

        DB::table('call_records')->where('cisco_call_id', $callId)->delete();
        DB::commit();
        DB::beginTransaction();
    }
});
