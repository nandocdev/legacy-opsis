<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Assignments\AssignEvaluatorToTeamAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Interactions\CreateManualInteractionAction;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\Interaction;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;

function integrityQueueFixture(): array
{
    $queue = CallQueue::create(['name' => 'CSQ_INT_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);

    $form = Form::create(['code' => 'QA-INT-'.uniqid(), 'name' => 'Integrity Form', 'is_active' => true]);
    $version = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'draft', 'source' => 'test']);
    $section = FormSection::create(['form_version_id' => $version->id, 'name' => 'General', 'orden' => 1]);
    $criteria = Criteria::create(['code' => 'INT-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio integridad',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);
    FormCriterion::create(['form_section_id' => $section->id, 'criteria_version_id' => $criteriaVersion->id, 'orden' => 1, 'weight' => 10]);
    $published = app(PublishFormVersionAction::class)->execute($version);

    QueueConfiguration::create([
        'queue_id' => $queue->id,
        'form_version_id' => $published->id,
        'sampling_strategy' => 'manual',
        'sampling_mode' => 'manual',
        'is_active' => true,
    ]);

    return [$queue];
}

function integrityEvaluator(bool $scoped = true): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findByName($scoped ? 'quality-evaluator' : 'quality-admin', 'web'));

    return $user;
}

function integrityClip(string $name = 'int.mp4'): UploadedFile
{
    return UploadedFile::fake()->create($name, 100, 'video/mp4');
}

function integrityMetadata(int $queueId, int $employeeId): array
{
    return [
        'queue_id' => $queueId,
        'agent_employee_id' => $employeeId,
        'call_started_at' => now()->subMinutes(30)->toDateTimeString(),
        'call_duration_seconds' => 120,
    ];
}

it('rechaza clip manual de un agente inexistente', function () {
    [$queue] = integrityQueueFixture();
    $evaluator = integrityEvaluator(false);

    app(CreateManualInteractionAction::class)->execute(
        integrityClip('noagent.mp4'), $evaluator, null,
        integrityMetadata($queue->id, 999999),
    );
})->throws(InvalidArgumentException::class, 'El agente no existe.');

it('rechaza clip manual de un agente inactivo', function () {
    [$queue] = integrityQueueFixture();
    $evaluator = integrityEvaluator(false);

    $team = Team::create(['name' => 'Int Team '.uniqid(), 'is_active' => true]);
    $employee = Employee::factory()->create(['team_id' => $team->id, 'is_active' => false]);

    app(CreateManualInteractionAction::class)->execute(
        integrityClip('inactive.mp4'), $evaluator, null,
        integrityMetadata($queue->id, $employee->id),
    );
})->throws(InvalidArgumentException::class, 'El agente no está activo.');

it('exige team asignado para subir clips de otros equipos', function () {
    [$queue] = integrityQueueFixture();
    $evaluator = integrityEvaluator(true);

    $teamA = Team::create(['name' => 'Int A '.uniqid(), 'is_active' => true]);
    $teamB = Team::create(['name' => 'Int B '.uniqid(), 'is_active' => true]);
    $agentB = Employee::factory()->create(['team_id' => $teamB->id]);

    app(AssignEvaluatorToTeamAction::class)->execute(
        $evaluator->id, $teamA->id,
        now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString(),
        null, $evaluator->id,
    );

    app(CreateManualInteractionAction::class)->execute(
        integrityClip('other.mp4'), $evaluator, null,
        integrityMetadata($queue->id, $agentB->id),
    );
})->throws(AuthorizationException::class);

it('permite subir clips del team asignado', function () {
    [$queue] = integrityQueueFixture();
    $evaluator = integrityEvaluator(true);

    $team = Team::create(['name' => 'Int Own '.uniqid(), 'is_active' => true]);
    $agent = Employee::factory()->create(['team_id' => $team->id]);

    app(AssignEvaluatorToTeamAction::class)->execute(
        $evaluator->id, $team->id,
        now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString(),
        null, $evaluator->id,
    );

    $interaction = app(CreateManualInteractionAction::class)->execute(
        integrityClip('own.mp4'), $evaluator, null,
        integrityMetadata($queue->id, $agent->id),
    );

    expect($interaction->source_type->value)->toBe('manual_clip_manual_metadata');
});

it('el índice parcial impide duplicar interaction ACD por call_record', function () {
    [$queue] = integrityQueueFixture();
    $evaluator = integrityEvaluator(false);

    $call = CallRecord::create([
        'cisco_call_id' => 'int-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0707',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => Employee::factory()->create()->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    Interaction::create([
        'source_type' => 'acd',
        'call_record_id' => $call->id,
        'agent_employee_id' => $call->employee_id,
        'queue_id' => $queue->id,
        'call_started_at' => now()->subMinutes(10),
        'call_duration_seconds' => 60,
        'metadata_source' => 'acd',
        'created_by_user_id' => $evaluator->id,
    ]);

    Interaction::create([
        'source_type' => 'acd',
        'call_record_id' => $call->id,
        'agent_employee_id' => $call->employee_id,
        'queue_id' => $queue->id,
        'call_started_at' => now()->subMinutes(10),
        'call_duration_seconds' => 60,
        'metadata_source' => 'acd',
        'created_by_user_id' => $evaluator->id,
    ]);
})->throws(UniqueConstraintViolationException::class);
