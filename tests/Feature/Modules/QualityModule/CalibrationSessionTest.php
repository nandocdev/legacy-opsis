<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Calibrations\AddCalibrationParticipantAction;
use App\Modules\QualityModule\Actions\Calibrations\CreateCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\FindCalibrationEligibleInteractionsAction;
use App\Modules\QualityModule\Actions\Calibrations\RemoveCalibrationParticipantAction;
use App\Modules\QualityModule\Actions\Calibrations\ScheduleCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationParticipantEvaluationAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\WithdrawCalibrationParticipantAction;
use App\Modules\QualityModule\Actions\Forms\CreateFormVersionAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\DTOs\CreateCalibrationSessionDTO;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\CalibrationType;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Exceptions\CalibrationSessionExistsException;
use App\Modules\QualityModule\Livewire\CalibrationCreate;
use App\Modules\QualityModule\Livewire\CalibrationIndex;
use App\Modules\QualityModule\Livewire\CalibrationShow;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

function calibrationFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_CAL_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create(['code' => 'QA-CAL-'.uniqid(), 'name' => 'Calibration Form', 'is_active' => true]);
    $version = FormVersion::create([
        'form_id' => $form->id,
        'version' => 1,
        'status' => 'draft',
        'source' => 'test',
    ]);
    $section = FormSection::create([
        'form_version_id' => $version->id,
        'name' => 'General',
        'orden' => 1,
    ]);
    $criteria = Criteria::create(['code' => 'CAL-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio de calibración',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);
    FormCriterion::create([
        'form_section_id' => $section->id,
        'criteria_version_id' => $criteriaVersion->id,
        'orden' => 1,
        'weight' => 10,
    ]);
    FormClassification::create([
        'form_version_id' => $version->id,
        'label' => 'Excelente',
        'min_score' => 90,
        'max_score' => 100,
        'color' => 'green',
    ]);

    $published = app(PublishFormVersionAction::class)->execute($version);

    QueueConfiguration::create([
        'queue_id' => $queue->id,
        'form_version_id' => $published->id,
        'is_active' => true,
    ]);

    $team = Team::create(['name' => 'Calibration Team '.uniqid(), 'is_active' => true]);
    $agentUser = User::factory()->create();
    $employee = Employee::factory()->create(['team_id' => $team->id, 'user_id' => $agentUser->id]);

    $sourceEvaluator = User::factory()->create();
    $sourceEvaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $call = CallRecord::create([
        'cisco_call_id' => 'cal-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0303',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employee->id,
    ]);

    $sourceEvaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'call_record_id' => $call->id,
        'form_version_id' => $published->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $sourceEvaluator->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 80,
        'score_base' => 80,
        'score_final' => 80,
        'max_score_applicable' => 10,
        'classification' => 'Excelente',
        'status' => 'completed',
    ]);

    $facilitator = User::factory()->create();
    $facilitator->assignRole(Role::findByName('quality-coordinator', 'web'));

    $participantA = User::factory()->create();
    $participantA->assignRole(Role::findByName('quality-evaluator', 'web'));

    $participantB = User::factory()->create();
    $participantB->assignRole(Role::findByName('quality-evaluator', 'web'));

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    return compact(
        'queue',
        'form',
        'version',
        'published',
        'criteriaVersion',
        'team',
        'agentUser',
        'employee',
        'sourceEvaluator',
        'call',
        'sourceEvaluation',
        'facilitator',
        'participantA',
        'participantB',
        'auditor',
    );
}

function createCalibrationSession(array $fixture, array $overrides = []): CalibrationSession
{
    $participants = $overrides['participants'] ?? [
        ['user_id' => $fixture['participantA']->id, 'role' => CalibrationParticipantRole::Evaluator->value],
        ['user_id' => $fixture['participantB']->id, 'role' => CalibrationParticipantRole::Evaluator->value],
    ];

    return app(CreateCalibrationSessionAction::class)->execute(new CreateCalibrationSessionDTO(
        source_evaluation_id: $fixture['sourceEvaluation']->id,
        facilitator_id: $fixture['facilitator']->id,
        created_by: $fixture['facilitator']->id,
        title: $overrides['title'] ?? 'Calibración de cierre',
        type: $overrides['type'] ?? CalibrationType::Internal,
        description: $overrides['description'] ?? 'Revisión de consistencia',
        objective: $overrides['objective'] ?? 'Alinear interpretación',
        scheduled_at: array_key_exists('scheduled_at', $overrides)
            ? $overrides['scheduled_at']
            : now()->addDay()->format('Y-m-d H:i:s'),
        score_threshold: $overrides['score_threshold'] ?? 10,
        participants: $participants,
    ));
}

it('crea una sesión programada con participantes y formulario congelado', function () {
    $fixture = calibrationFixture();

    $session = createCalibrationSession($fixture);

    expect($session->status)->toBe(CalibrationSessionStatus::Scheduled)
        ->and($session->form_version_id)->toBe($fixture['published']->id)
        ->and($session->call_record_id)->toBe($fixture['call']->id)
        ->and($session->participants)->toHaveCount(2)
        ->and($session->participants->first()->status)->toBe(CalibrationParticipantStatus::Assigned);
});

it('permite calibrar una evaluacion historica V1 despues de publicar V2', function () {
    $fixture = calibrationFixture();

    $versionTwo = app(CreateFormVersionAction::class)->execute(
        $fixture['form']->id,
        $fixture['published']->id,
    );
    app(PublishFormVersionAction::class)->execute($versionTwo);

    expect($fixture['published']->fresh()->isValidForExistingEvaluations())->toBeTrue();

    $session = createCalibrationSession($fixture);
    $started = app(StartCalibrationSessionAction::class)->execute($session);
    $participant = $started->participants()
        ->where('user_id', $fixture['participantA']->id)
        ->firstOrFail();

    $evaluation = app(StartCalibrationParticipantEvaluationAction::class)->execute(
        $started,
        $participant,
        $fixture['participantA']->id,
    );

    expect($evaluation->form_version_id)->toBe($fixture['published']->id)
        ->and($evaluation->formVersion->isValidForExistingEvaluations())->toBeTrue();
});

it('impide dos calibraciones activas para la misma evaluación de origen', function () {
    $fixture = calibrationFixture();

    createCalibrationSession($fixture);
    createCalibrationSession($fixture);
})->throws(CalibrationSessionExistsException::class);

it('exige dos evaluadores para programar e iniciar la sesión', function () {
    $fixture = calibrationFixture();

    $session = createCalibrationSession($fixture, [
        'scheduled_at' => null,
        'participants' => [
            ['user_id' => $fixture['participantA']->id, 'role' => CalibrationParticipantRole::Evaluator->value],
        ],
    ]);

    expect($session->status)->toBe(CalibrationSessionStatus::Draft);

    app(ScheduleCalibrationSessionAction::class)->execute($session, now()->addDay()->format('Y-m-d H:i:s'));
})->throws(InvalidArgumentException::class);

it('programa e inicia una sesión con dos evaluadores', function () {
    $fixture = calibrationFixture();

    $session = createCalibrationSession($fixture, ['scheduled_at' => null]);

    $scheduled = app(ScheduleCalibrationSessionAction::class)->execute($session, now()->addDay()->format('Y-m-d H:i:s'));
    expect($scheduled->status)->toBe(CalibrationSessionStatus::Scheduled);

    $started = app(StartCalibrationSessionAction::class)->execute($scheduled);
    expect($started->status)->toBe(CalibrationSessionStatus::InProgress)
        ->and($started->started_at)->not->toBeNull();
});

it('gestiona altas retiros y eliminación de participantes sin evaluación', function () {
    $fixture = calibrationFixture();

    $session = createCalibrationSession($fixture, ['scheduled_at' => null]);

    $extra = User::factory()->create();
    $extra->assignRole(Role::findByName('quality-evaluator', 'web'));

    $participant = app(AddCalibrationParticipantAction::class)->execute(
        $session,
        $extra->id,
        CalibrationParticipantRole::Evaluator,
    );

    expect($session->participants()->count())->toBe(3);

    app(AddCalibrationParticipantAction::class)->execute($session, $extra->id, CalibrationParticipantRole::Observer);
})->throws(InvalidArgumentException::class);

it('retira un participante antes de iniciar y conserva el historial', function () {
    $fixture = calibrationFixture();
    $session = createCalibrationSession($fixture, ['scheduled_at' => null]);
    $participant = $session->participants()->first();

    app(WithdrawCalibrationParticipantAction::class)->execute($participant, 'No disponible');

    expect($participant->fresh()->status)->toBe(CalibrationParticipantStatus::Withdrawn);
});

it('elimina participantes sin evaluación solo antes de iniciar', function () {
    $fixture = calibrationFixture();
    $session = createCalibrationSession($fixture, ['scheduled_at' => null]);
    $participant = $session->participants()->first();

    app(RemoveCalibrationParticipantAction::class)->execute($participant);

    expect($session->participants()->count())->toBe(1);
});

it('excluye la evaluación de origen de las interacciones elegibles al tener sesión activa', function () {
    $fixture = calibrationFixture();

    $before = app(FindCalibrationEligibleInteractionsAction::class)->execute([], $fixture['facilitator']);
    expect(collect($before->items())->pluck('id'))->toContain($fixture['sourceEvaluation']->id);

    createCalibrationSession($fixture);

    $after = app(FindCalibrationEligibleInteractionsAction::class)->execute([], $fixture['facilitator']);
    expect(collect($after->items())->pluck('id'))->not->toContain($fixture['sourceEvaluation']->id);
});

it('permite evaluaciones de calibración múltiples sin romper la unicidad operativa', function () {
    $fixture = calibrationFixture();

    Evaluation::create([
        'queue_id' => $fixture['queue']->id,
        'call_record_id' => $fixture['call']->id,
        'form_version_id' => $fixture['published']->id,
        'evaluation_purpose' => EvaluationPurpose::Calibration,
        'employee_id' => $fixture['employee']->id,
        'evaluator_id' => $fixture['participantA']->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 80,
        'status' => 'completed',
    ]);

    Evaluation::create([
        'queue_id' => $fixture['queue']->id,
        'call_record_id' => $fixture['call']->id,
        'form_version_id' => $fixture['published']->id,
        'evaluation_purpose' => EvaluationPurpose::Calibration,
        'employee_id' => $fixture['employee']->id,
        'evaluator_id' => $fixture['participantB']->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 70,
        'status' => 'completed',
    ]);

    expect(Evaluation::calibration()->where('call_record_id', $fixture['call']->id)->count())->toBe(2)
        ->and(Evaluation::operational()->where('call_record_id', $fixture['call']->id)->count())->toBe(1);
});

it('aplica alcance de acceso a facilitador participante auditor y terceros', function () {
    $fixture = calibrationFixture();
    $session = createCalibrationSession($fixture);

    expect(Gate::forUser($fixture['facilitator'])->allows('view', $session))->toBeTrue()
        ->and(Gate::forUser($fixture['participantA'])->allows('view', $session))->toBeTrue()
        ->and(Gate::forUser($fixture['auditor'])->allows('view', $session))->toBeTrue()
        ->and(Gate::forUser($fixture['agentUser'])->allows('view', $session))->toBeFalse()
        ->and(Gate::forUser(User::factory()->create())->allows('view', $session))->toBeFalse();
});

it('expone bandeja creación y detalle con control de acceso', function () {
    $fixture = calibrationFixture();
    $session = createCalibrationSession($fixture);

    $this->actingAs($fixture['facilitator'])->get(route('quality.calibrations.index'))->assertOk();
    $this->actingAs($fixture['facilitator'])->get(route('quality.calibrations.create'))->assertOk();
    $this->actingAs($fixture['facilitator'])->get(route('quality.calibrations.show', $session->id))->assertOk();

    $this->actingAs($fixture['participantA'])->get(route('quality.calibrations.index'))->assertOk();
    $this->actingAs($fixture['participantA'])->get(route('quality.calibrations.show', $session->id))->assertOk();
    $this->actingAs($fixture['participantA'])->get(route('quality.calibrations.create'))->assertForbidden();

    $this->actingAs($fixture['agentUser'])->get(route('quality.calibrations.show', $session->id))->assertForbidden();
    $this->actingAs($fixture['agentUser'])->get(route('quality.calibrations.index'))->assertForbidden();
});

it('crea una calibración desde el componente Livewire', function () {
    $fixture = calibrationFixture();

    Livewire::actingAs($fixture['facilitator'])
        ->test(CalibrationCreate::class)
        ->set('sourceEvaluationId', $fixture['sourceEvaluation']->id)
        ->set('title', 'Calibración UI')
        ->set('facilitatorId', $fixture['facilitator']->id)
        ->set('participants.0.user_id', $fixture['participantA']->id)
        ->set('participants.0.role', 'evaluator')
        ->set('participants.1.user_id', $fixture['participantB']->id)
        ->set('participants.1.role', 'evaluator')
        ->call('submit')
        ->assertHasNoErrors();

    expect(CalibrationSession::where('title', 'Calibración UI')->exists())->toBeTrue();
});

it('renderiza la bandeja y agrega participantes desde el detalle', function () {
    $fixture = calibrationFixture();
    $session = createCalibrationSession($fixture, ['scheduled_at' => null]);

    Livewire::actingAs($fixture['facilitator'])
        ->test(CalibrationIndex::class)
        ->assertOk();

    $extra = User::factory()->create();
    $extra->assignRole(Role::findByName('quality-evaluator', 'web'));

    Livewire::actingAs($fixture['facilitator'])
        ->test(CalibrationShow::class, ['session' => $session])
        ->set('participantUserId', $extra->id)
        ->set('participantRole', 'evaluator')
        ->set('participantNotes', 'Invitado')
        ->call('addParticipant')
        ->assertHasNoErrors();

    expect($session->participants()->where('user_id', $extra->id)->exists())->toBeTrue();
});

it('protege la evaluación de calibración frente al agente y terceros', function () {
    $fixture = calibrationFixture();
    $session = createCalibrationSession($fixture);

    $participant = $session->participants()->where('user_id', $fixture['participantA']->id)->firstOrFail();

    $calibrationEvaluation = Evaluation::create([
        'queue_id' => $fixture['queue']->id,
        'call_record_id' => $fixture['call']->id,
        'form_version_id' => $fixture['published']->id,
        'evaluation_purpose' => EvaluationPurpose::Calibration,
        'employee_id' => $fixture['employee']->id,
        'evaluator_id' => $fixture['participantA']->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'status' => 'in_progress',
    ]);

    $participant->update(['evaluation_id' => $calibrationEvaluation->id]);

    expect(Gate::forUser($fixture['participantA'])->allows('view', $calibrationEvaluation))->toBeTrue()
        ->and(Gate::forUser($fixture['agentUser'])->allows('view', $calibrationEvaluation))->toBeFalse()
        ->and(Gate::forUser($fixture['auditor'])->allows('view', $calibrationEvaluation))->toBeTrue();

    $stranger = User::factory()->create();
    $stranger->givePermissionTo('quality.calibrations.view');

    expect(Gate::forUser($stranger)->allows('view', $calibrationEvaluation))->toBeFalse()
        ->and(Gate::forUser($fixture['participantA'])->allows('evaluate', $calibrationEvaluation))->toBeFalse();

    app(StartCalibrationSessionAction::class)->execute($session);

    expect(Gate::forUser($fixture['participantA'])->allows('evaluate', $calibrationEvaluation->fresh()))->toBeTrue()
        ->and(Gate::forUser($stranger)->allows('evaluate', $calibrationEvaluation->fresh()))->toBeFalse();
});

it('muestra las sesiones de calibración en el resultado de la evaluación de origen', function () {
    $fixture = calibrationFixture();
    $session = createCalibrationSession($fixture);

    $this->actingAs($fixture['facilitator'])
        ->get(route('quality.evaluations.result', $fixture['sourceEvaluation']->id))
        ->assertOk()
        ->assertSee($session->code)
        ->assertSee('Calibraciones');
});
