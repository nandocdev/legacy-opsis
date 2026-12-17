<?php

declare(strict_types=1);

use App\Modules\AnalyticsModule\Jobs\RefreshDataMartJob;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\FilesystemModule\Models\File;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Intelligence\BuildAnalyticalBaseQueryAction;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Interaction;
use App\Modules\QualityModule\Models\ManualInteraction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    Log::spy();
});

function factSourceFixture(): array
{
    $queue = CallQueue::create(['name' => 'CSQ_F4SRC_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);
    $evaluator = User::factory()->create();
    $employeeA = Employee::factory()->create();
    $employeeB = Employee::factory()->create();

    $call = CallRecord::create([
        'cisco_call_id' => 'f4src-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0701',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employeeA->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    $interactionA = Interaction::create([
        'source_type' => 'acd',
        'call_record_id' => $call->id,
        'agent_employee_id' => $employeeA->id,
        'queue_id' => $queue->id,
        'call_started_at' => now()->subMinutes(10),
        'call_duration_seconds' => 120,
        'metadata_source' => 'acd',
        'created_by_user_id' => $evaluator->id,
    ]);

    $evalA = Evaluation::create([
        'queue_id' => $queue->id,
        'call_record_id' => $call->id,
        'interaction_id' => $interactionA->id,
        'employee_id' => $employeeA->id,
        'evaluator_id' => $evaluator->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 80,
        'score_base' => 80,
        'score_final' => 80,
        'status' => EvaluationStatus::Completed->value,
    ]);

    $checksumC = hash('sha256', uniqid('f4src', true));
    $fileC = File::create([
        'user_id' => $evaluator->id,
        'name' => 'f4src.mp4',
        'original_name' => 'f4src.mp4',
        'path' => 'qa/f4src.mp4',
        'disk' => 'local',
        'size' => 1024,
        'mime_type' => 'video/mp4',
        'extension' => 'mp4',
        'is_public' => false,
    ]);
    $manualC = ManualInteraction::create([
        'file_id' => $fileC->id,
        'source_file_path' => 'OBS/f4src',
        'clip_duration_seconds' => 90,
        'clip_checksum' => $checksumC,
        'agent_employee_id' => $employeeB->id,
        'queue_id' => $queue->id,
        'call_started_at' => now()->subHour(),
        'call_duration_seconds' => 90,
        'extracted_by_user_id' => $evaluator->id,
        'extracted_at' => now(),
    ]);
    $interactionC = Interaction::create([
        'source_type' => 'manual_clip_manual_metadata',
        'manual_interaction_id' => $manualC->id,
        'agent_employee_id' => $employeeB->id,
        'queue_id' => $queue->id,
        'call_started_at' => now()->subHour(),
        'call_duration_seconds' => 90,
        'file_id' => $fileC->id,
        'clip_checksum' => $checksumC,
        'metadata_source' => 'manual',
        'created_by_user_id' => $evaluator->id,
    ]);

    $evalC = Evaluation::create([
        'queue_id' => $queue->id,
        'interaction_id' => $interactionC->id,
        'employee_id' => $employeeB->id,
        'evaluator_id' => $evaluator->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 70,
        'score_base' => 70,
        'score_final' => 70,
        'status' => EvaluationStatus::Completed->value,
    ]);

    return compact('queue', 'evaluator', 'employeeA', 'employeeB', 'interactionA', 'interactionC', 'evalA', 'evalC');
}

it('escribe interaction y origen en fact_quality', function () {
    $fixture = factSourceFixture();

    (new RefreshDataMartJob(
        CarbonImmutable::now()->startOfDay(),
        CarbonImmutable::now()->endOfDay(),
    ))->handle();

    $rowA = DB::table('fact_quality')->where('source_evaluation_id', $fixture['evalA']->id)->first();
    $rowC = DB::table('fact_quality')->where('source_evaluation_id', $fixture['evalC']->id)->first();

    expect($rowA)->not->toBeNull()
        ->and($rowA->interaction_id)->toBe($fixture['interactionA']->id)
        ->and($rowA->source_type)->toBe('acd')
        ->and($rowA->metadata_source)->toBe('acd')
        ->and($rowC)->not->toBeNull()
        ->and($rowC->interaction_id)->toBe($fixture['interactionC']->id)
        ->and($rowC->source_type)->toBe('manual_clip_manual_metadata')
        ->and($rowC->metadata_source)->toBe('manual');
});

it('filtra la base analítica por origen sin mezclar muestreos', function () {
    factSourceFixture();

    $base = ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString()];

    $all = app(BuildAnalyticalBaseQueryAction::class)->execute(
        AnalyticalContextDTO::fromFilters($base), now()->toDateString(), now()->toDateString(),
    )->count();

    $acd = app(BuildAnalyticalBaseQueryAction::class)->execute(
        AnalyticalContextDTO::fromFilters($base + ['source_type' => 'acd']), now()->toDateString(), now()->toDateString(),
    )->count();

    $manual = app(BuildAnalyticalBaseQueryAction::class)->execute(
        AnalyticalContextDTO::fromFilters($base + ['source_type' => 'manual_clip_manual_metadata']), now()->toDateString(), now()->toDateString(),
    )->count();

    expect($all)->toBeGreaterThanOrEqual(2)
        ->and($acd)->toBeGreaterThanOrEqual(1)
        ->and($manual)->toBeGreaterThanOrEqual(1)
        ->and($acd + $manual)->toBe($all);
});

it('rechaza orígenes inválidos en el contexto analítico', function () {
    AnalyticalContextDTO::fromFilters(['source_type' => 'whatsapp']);
})->throws(InvalidArgumentException::class);
