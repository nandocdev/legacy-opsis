<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Interactions\CreateManualInteractionAction;
use App\Modules\QualityModule\Actions\Interactions\StartManualEvaluationAction;
use App\Modules\QualityModule\Enums\InteractionSourceType;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Http\UploadedFile;

function manualFlowQueue(): array
{
    $queue = CallQueue::create(['name' => 'CSQ_F1_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);

    $form = Form::create(['code' => 'QA-F1-'.uniqid(), 'name' => 'F1 Form', 'is_active' => true]);
    $version = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'draft', 'source' => 'test']);
    $section = FormSection::create(['form_version_id' => $version->id, 'name' => 'General', 'orden' => 1]);
    $criteria = Criteria::create(['code' => 'F1-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio F1',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);
    FormCriterion::create(['form_section_id' => $section->id, 'criteria_version_id' => $criteriaVersion->id, 'orden' => 1, 'weight' => 10]);
    $published = app(PublishFormVersionAction::class)->execute($version);

    QueueConfiguration::create([
        'queue_id' => $queue->id,
        'form_version_id' => $published->id,
        'sampling_strategy' => 'manual',
        'sampling_mode' => 'mixed',
        'is_active' => true,
    ]);

    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-admin', 'web'));
    $employee = Employee::factory()->create();

    return [$queue, $evaluator, $employee];
}

function fakeClip(string $name = 'clip.mp4'): UploadedFile
{
    return UploadedFile::fake()->create($name, 100, 'video/mp4');
}

it('crea evaluation modo B desde call_record elegible', function () {
    [$queue, $evaluator, $employee] = manualFlowQueue();

    $call = CallRecord::create([
        'cisco_call_id' => 'f1b-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0101',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employee->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    $interaction = app(CreateManualInteractionAction::class)->execute(
        fakeClip('b.mp4'), $evaluator, $call->id,
        ['queue_id' => $queue->id],
        'OBS/sesion1', '00:01:00-00:02:00', 'nota B',
    );

    expect($interaction->source_type)->toBe(InteractionSourceType::ManualClipWithAcd)
        ->and((int) $interaction->agent_employee_id)->toBe((int) $call->employee_id)
        ->and((int) $interaction->queue_id)->toBe((int) $queue->id);

    $evaluation = app(StartManualEvaluationAction::class)->execute($interaction, $evaluator->id);

    expect($evaluation->interaction_id)->toBe($interaction->id)
        ->and((int) $evaluation->call_record_id)->toBe((int) $call->id);
});

it('crea evaluation modo C con metadata manual', function () {
    [$queue, $evaluator, $employee] = manualFlowQueue();

    $interaction = app(CreateManualInteractionAction::class)->execute(
        fakeClip('c.mp4'), $evaluator, null,
        [
            'queue_id' => $queue->id,
            'agent_employee_id' => $employee->id,
            'call_started_at' => now()->subMinutes(30)->toDateTimeString(),
            'call_duration_seconds' => 180,
        ],
        'OBS/sesion2', '00:00:10-00:03:10', 'nota C',
    );

    expect($interaction->source_type)->toBe(InteractionSourceType::ManualClipManualMetadata)
        ->and($interaction->call_record_id)->toBeNull();

    $evaluation = app(StartManualEvaluationAction::class)->execute($interaction, $evaluator->id);

    expect($evaluation->interaction_id)->toBe($interaction->id)
        ->and($evaluation->call_record_id)->toBeNull()
        ->and((int) $evaluation->employee_id)->toBe((int) $employee->id);
});

it('bloquea clip manual en cola sin formulario publicado', function () {
    [$queue, $evaluator, $employee] = manualFlowQueue();
    $queue->update(['name' => 'CSQ_NOFORM_'.uniqid()]);
    $plain = CallQueue::create(['name' => 'CSQ_PLAIN_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);
    $admin = $evaluator;

    app(CreateManualInteractionAction::class)->execute(
        fakeClip('d.mp4'), $admin, null,
        [
            'queue_id' => $plain->id,
            'agent_employee_id' => $employee->id,
            'call_started_at' => now()->toDateTimeString(),
            'call_duration_seconds' => 60,
        ],
    );
})->throws(InvalidArgumentException::class);
