<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\FilesystemModule\Models\File;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Interactions\CreateInteractionAction;
use App\Modules\QualityModule\DTOs\CreateInteractionDTO;
use App\Modules\QualityModule\Enums\InteractionSourceType;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Interaction;
use App\Modules\QualityModule\Models\ManualInteraction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

function interactionFixture(): array
{
    $queue = CallQueue::create(['name' => 'CSQ_F05_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);
    $employee = Employee::factory()->create();
    $evaluator = User::factory()->create();

    $call = CallRecord::create([
        'cisco_call_id' => 'f05-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0505',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employee->id,
        'talk_time' => 120,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    return [$queue, $employee, $evaluator, $call];
}

it('crea interaction modo A materializando metadatos del call_record', function () {
    [$queue, $employee, $evaluator, $call] = interactionFixture();

    $interaction = app(CreateInteractionAction::class)->execute(new CreateInteractionDTO(
        sourceType: InteractionSourceType::Acd,
        agentEmployeeId: $employee->id,
        queueId: $queue->id,
        callStartedAt: now()->toDateTimeString(),
        callRecordId: $call->id,
        createdByUserId: $evaluator->id,
    ));

    expect($interaction->source_type)->toBe(InteractionSourceType::Acd)
        ->and((int) $interaction->agent_employee_id)->toBe((int) $employee->id)
        ->and((int) $interaction->queue_id)->toBe((int) $queue->id)
        ->and($interaction->metadata_source)->toBe('acd');
});

it('rechaza reutilizar el mismo clip manual en dos interactions', function () {
    [$queue, $employee, $evaluator, $call] = interactionFixture();
    $checksum = hash('sha256', (string) Str::uuid());

    $file = File::create([
        'user_id' => $evaluator->id,
        'name' => 'clip.mp4',
        'original_name' => 'clip.mp4',
        'path' => 'qa/clip.mp4',
        'disk' => 'local',
        'size' => 1024,
        'mime_type' => 'video/mp4',
        'extension' => 'mp4',
    ]);

    $manual = ManualInteraction::create([
        'file_id' => $file->id,
        'source_file_path' => 'OBS/session1',
        'clip_duration_seconds' => 60,
        'clip_checksum' => $checksum,
        'queue_id' => $queue->id,
        'agent_employee_id' => $employee->id,
        'call_started_at' => now(),
        'call_duration_seconds' => 60,
        'extracted_by_user_id' => $evaluator->id,
        'extracted_at' => now(),
    ]);

    app(CreateInteractionAction::class)->execute(new CreateInteractionDTO(
        sourceType: InteractionSourceType::ManualClipManualMetadata,
        agentEmployeeId: $employee->id,
        queueId: $queue->id,
        callStartedAt: now()->toDateTimeString(),
        manualInteractionId: $manual->id,
        fileId: $file->id,
        clipDurationSeconds: 60,
        clipChecksum: $checksum,
        createdByUserId: $evaluator->id,
    ));

    app(CreateInteractionAction::class)->execute(new CreateInteractionDTO(
        sourceType: InteractionSourceType::ManualClipManualMetadata,
        agentEmployeeId: $employee->id,
        queueId: $queue->id,
        callStartedAt: now()->toDateTimeString(),
        manualInteractionId: $manual->id,
        fileId: $file->id,
        clipDurationSeconds: 60,
        clipChecksum: $checksum,
        createdByUserId: $evaluator->id,
    ));
})->throws(InvalidArgumentException::class);

it('la BD impide dos manual_interactions con el mismo checksum', function () {
    [$queue, $employee, $evaluator] = interactionFixture();
    $checksum = hash('sha256', (string) Str::uuid());

    $file = File::create([
        'user_id' => $evaluator->id,
        'name' => 'clip.mp4',
        'original_name' => 'clip.mp4',
        'path' => 'qa/clip2.mp4',
        'disk' => 'local',
        'size' => 1024,
        'mime_type' => 'video/mp4',
        'extension' => 'mp4',
    ]);

    $attrs = [
        'file_id' => $file->id,
        'source_file_path' => 'OBS/session1',
        'clip_duration_seconds' => 60,
        'clip_checksum' => $checksum,
        'queue_id' => $queue->id,
        'agent_employee_id' => $employee->id,
        'call_started_at' => now(),
        'call_duration_seconds' => 60,
        'extracted_by_user_id' => $evaluator->id,
        'extracted_at' => now(),
    ];

    ManualInteraction::create($attrs);
    ManualInteraction::create($attrs);
})->throws(UniqueConstraintViolationException::class);

it('vincula evaluaciones existentes a interactions modo A en backfill', function () {
    [$queue, $employee, $evaluator, $call] = interactionFixture();

    $evaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'call_record_id' => $call->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $evaluator->id,
        'assigned_to' => $evaluator->id,
        'status' => 'in_progress',
    ]);

    $interaction = app(CreateInteractionAction::class)->execute(new CreateInteractionDTO(
        sourceType: InteractionSourceType::Acd,
        agentEmployeeId: $employee->id,
        queueId: $queue->id,
        callStartedAt: now()->toDateTimeString(),
        callRecordId: $call->id,
        createdByUserId: $evaluator->id,
    ));

    $evaluation->update(['interaction_id' => $interaction->id]);

    expect($evaluation->fresh()->interaction)->toBeInstanceOf(Interaction::class)
        ->and($evaluation->fresh()->interaction->id)->toBe($interaction->id);
});
