<?php

declare(strict_types=1);

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Calibrations\BuildCalibrationComparisonAction;
use App\Modules\QualityModule\Actions\Calibrations\CheckCalibrationSessionSubmissionReadinessAction;
use App\Modules\QualityModule\Actions\Calibrations\CreateCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\DetectCalibrationDiscrepanciesAction;
use App\Modules\QualityModule\Actions\Calibrations\FinalizeCalibrationParticipantEvaluationAction;
use App\Modules\QualityModule\Actions\Calibrations\SaveCalibrationParticipantEvaluationDraftAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationParticipantEvaluationAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\TransitionCalibrationSessionToReviewingAction;
use App\Modules\QualityModule\Actions\Calibrations\WithdrawCalibrationParticipantAction;
use App\Modules\QualityModule\Actions\Coaching\CreateCoachingSessionAction;
use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\DTOs\CreateCalibrationSessionDTO;
use App\Modules\QualityModule\DTOs\CreateCoachingSessionDTO;
use App\Modules\QualityModule\Enums\CalibrationDiscrepancyType;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Exceptions\CalibrationComparisonNotAvailableException;
use App\Modules\QualityModule\Livewire\CalibrationCompare;
use App\Modules\QualityModule\Livewire\CalibrationShow;
use App\Modules\QualityModule\Livewire\EvaluationStation;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Feedback;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormRedFlag;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

function calibrationEvaluationFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_EVAL_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create(['code' => 'QA-EVAL-'.uniqid(), 'name' => 'Calibration Evaluation Form', 'is_active' => true]);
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

    $criteriaOne = Criteria::create(['code' => 'EVAL-1-'.uniqid()]);
    $criteriaVersionOne = CriteriaVersion::create([
        'criteria_id' => $criteriaOne->id,
        'version' => 1,
        'criterio_text' => 'Apertura correcta',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);
    FormCriterion::create([
        'form_section_id' => $section->id,
        'criteria_version_id' => $criteriaVersionOne->id,
        'orden' => 1,
        'weight' => 10,
    ]);

    $criteriaTwo = Criteria::create(['code' => 'EVAL-2-'.uniqid()]);
    $criteriaVersionTwo = CriteriaVersion::create([
        'criteria_id' => $criteriaTwo->id,
        'version' => 1,
        'criterio_text' => 'Cierre correcto',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);
    FormCriterion::create([
        'form_section_id' => $section->id,
        'criteria_version_id' => $criteriaVersionTwo->id,
        'orden' => 2,
        'weight' => 10,
    ]);

    FormClassification::create([
        'form_version_id' => $version->id,
        'label' => 'Excelente',
        'min_score' => 90,
        'max_score' => 100,
        'color' => 'green',
    ]);

    $redFlag = RedFlagCriteria::create([
        'criterio_text' => 'No verificó identidad',
        'perdida' => 20,
        'impact_type' => FindingImpact::Penalty,
        'impact_value' => 20,
        'is_active' => true,
    ]);
    FormRedFlag::create([
        'form_version_id' => $version->id,
        'red_flag_criteria_id' => $redFlag->id,
    ]);

    $published = app(PublishFormVersionAction::class)->execute($version);

    QueueConfiguration::create([
        'queue_id' => $queue->id,
        'form_version_id' => $published->id,
        'is_active' => true,
    ]);

    $team = Team::create(['name' => 'Calibration Eval Team '.uniqid(), 'is_active' => true]);
    $agentUser = User::factory()->create();
    $employee = Employee::factory()->create(['team_id' => $team->id, 'user_id' => $agentUser->id]);

    $sourceEvaluator = User::factory()->create();
    $sourceEvaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $call = CallRecord::create([
        'cisco_call_id' => 'cal-eval-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0404',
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
        'max_score_applicable' => 20,
        'classification' => 'Excelente',
        'status' => 'completed',
    ]);

    $facilitator = User::factory()->create();
    $facilitator->assignRole(Role::findByName('quality-coordinator', 'web'));

    $participantA = User::factory()->create();
    $participantA->assignRole(Role::findByName('quality-evaluator', 'web'));
    $participantB = User::factory()->create();
    $participantB->assignRole(Role::findByName('quality-evaluator', 'web'));
    $observer = User::factory()->create();
    $observer->assignRole(Role::findByName('quality-evaluator', 'web'));

    $session = app(CreateCalibrationSessionAction::class)->execute(new CreateCalibrationSessionDTO(
        source_evaluation_id: $sourceEvaluation->id,
        facilitator_id: $facilitator->id,
        created_by: $facilitator->id,
        title: 'Calibración de evaluación',
        scheduled_at: now()->addDay()->format('Y-m-d H:i:s'),
        participants: [
            ['user_id' => $participantA->id, 'role' => CalibrationParticipantRole::Evaluator->value],
            ['user_id' => $participantB->id, 'role' => CalibrationParticipantRole::Evaluator->value],
            ['user_id' => $observer->id, 'role' => CalibrationParticipantRole::Observer->value],
        ],
    ));

    $session = app(StartCalibrationSessionAction::class)->execute($session);
    $session->load('participants.user', 'participants.evaluation');

    return compact(
        'queue',
        'form',
        'version',
        'published',
        'criteriaVersionOne',
        'criteriaVersionTwo',
        'redFlag',
        'team',
        'agentUser',
        'employee',
        'call',
        'sourceEvaluation',
        'facilitator',
        'participantA',
        'participantB',
        'observer',
        'session',
    );
}

function calibrationParticipantFor(array $fixture, User $user): CalibrationParticipant
{
    return $fixture['session']->participants()->where('user_id', $user->id)->firstOrFail();
}

function startCalibrationParticipantEvaluation(array $fixture, User $user): Evaluation
{
    $participant = calibrationParticipantFor($fixture, $user);

    return app(StartCalibrationParticipantEvaluationAction::class)->execute(
        $fixture['session'],
        $participant,
        $user->id,
    );
}

function finalizeCalibrationUser(array $fixture, User $user, array $answers, array $redFlagIds = []): void
{
    startCalibrationParticipantEvaluation($fixture, $user);

    $participant = calibrationParticipantFor($fixture, $user);

    app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant->fresh(),
        $user->id,
        $answers,
        $redFlagIds,
    );
}

it('inicia una evaluación de calibración con el formulario congelado y la asocia al participante', function () {
    $fixture = calibrationEvaluationFixture();
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);

    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    expect($evaluation->evaluation_purpose)->toBe(EvaluationPurpose::Calibration)
        ->and($evaluation->status)->toBe(EvaluationStatus::InProgress)
        ->and($evaluation->form_version_id)->toBe($fixture['published']->id)
        ->and($evaluation->call_record_id)->toBe($fixture['call']->id)
        ->and($evaluation->evaluator_id)->toBe($fixture['participantA']->id)
        ->and($participant->evaluation_id)->toBe($evaluation->id)
        ->and($participant->status)->toBe(CalibrationParticipantStatus::Assigned);
});

it('recupera la misma evaluación al iniciar dos veces', function () {
    $fixture = calibrationEvaluationFixture();
    $first = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $second = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);

    expect($second->id)->toBe($first->id)
        ->and(Evaluation::calibration()->where('call_record_id', $fixture['call']->id)->count())->toBe(1);
});

it('guarda borrador con respuestas comentarios y evidencia sin entregar', function () {
    $fixture = calibrationEvaluationFixture();
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    app(SaveCalibrationParticipantEvaluationDraftAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => [
                'respuesta' => 'cumple',
                'comentario' => 'Apertura conforme',
                'evidencia' => 'https://evidencia.test/apertura',
            ],
        ],
        [],
        'Observación de borrador',
    );

    $evaluation->refresh();
    $score = $evaluation->scores()->first();

    expect($evaluation->status)->toBe(EvaluationStatus::InProgress)
        ->and($participant->fresh()->status)->toBe(CalibrationParticipantStatus::Assigned)
        ->and($evaluation->callobs)->toBe('Observación de borrador')
        ->and($score?->respuesta?->value)->toBe('cumple')
        ->and($score?->comentario)->toBe('Apertura conforme')
        ->and($score?->evidencia)->toBe('https://evidencia.test/apertura');
});

it('finaliza la evaluación aplicando scoring de Core QA y registrando la entrega', function () {
    $fixture = calibrationEvaluationFixture();
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    $result = app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );

    expect($result->evaluation->status)->toBe(EvaluationStatus::Completed)
        ->and($result->evaluation->score_final)->toBe(100)
        ->and($result->evaluation->evaluation_purpose)->toBe(EvaluationPurpose::Calibration)
        ->and($participant->fresh()->status)->toBe(CalibrationParticipantStatus::Submitted)
        ->and($participant->fresh()->submitted_at)->not->toBeNull()
        ->and($result->readiness['submitted'])->toBe(1)
        ->and($result->readiness['ready'])->toBeFalse();
});

it('aplica penalizaciones de hallazgos y conserva snapshots propios', function () {
    $fixture = calibrationEvaluationFixture();
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    $result = app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
        [$fixture['redFlag']->id],
    );

    $snapshot = $evaluation->scores()->first();

    expect($result->evaluation->score_final)->toBe(80)
        ->and($result->evaluation->has_redflag)->toBeTrue()
        ->and($result->evaluation->redFlags)->toHaveCount(1)
        ->and($snapshot?->criterio_text)->toBe('Apertura correcta')
        ->and($snapshot?->peso)->toBe(10);
});

it('calcula readiness cuando todos los evaluadores requeridos entregan', function () {
    $fixture = calibrationEvaluationFixture();
    $readiness = app(CheckCalibrationSessionSubmissionReadinessAction::class);

    $first = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $firstParticipant = calibrationParticipantFor($fixture, $fixture['participantA']);
    app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $firstParticipant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );

    $partial = $readiness->execute($fixture['session']);

    expect($partial['ready'])->toBeFalse()
        ->and($partial['required'])->toBe(2)
        ->and($partial['submitted'])->toBe(1)
        ->and($partial['pending'])->toBe(1);

    startCalibrationParticipantEvaluation($fixture, $fixture['participantB']);
    $secondParticipant = calibrationParticipantFor($fixture, $fixture['participantB']);
    app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $secondParticipant,
        $fixture['participantB']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'parcial'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'no_cumple'],
        ],
    );

    $ready = $readiness->execute($fixture['session']);

    expect($ready['ready'])->toBeTrue()
        ->and($ready['required'])->toBe(2)
        ->and($ready['submitted'])->toBe(2)
        ->and($ready['pending'])->toBe(0);
});

it('no permite finalizar dos veces ni modificar una evaluación entregada', function () {
    $fixture = calibrationEvaluationFixture();
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    $first = app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );

    $second = app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant->fresh(),
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );

    expect($second->evaluation->id)->toBe($first->evaluation->id)
        ->and($second->evaluation->status)->toBe(EvaluationStatus::Completed);

    app(SaveCalibrationParticipantEvaluationDraftAction::class)->execute(
        $participant->fresh(),
        $fixture['participantA']->id,
        [$fixture['criteriaVersionOne']->id => ['respuesta' => 'no_cumple']],
    );
})->throws(InvalidArgumentException::class);

it('protege la independencia entre participantes y bloquea al agente', function () {
    $fixture = calibrationEvaluationFixture();
    $evaluationA = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $participantA = calibrationParticipantFor($fixture, $fixture['participantA']);

    expect(Gate::forUser($fixture['participantA'])->allows('view', $evaluationA))->toBeTrue()
        ->and(Gate::forUser($fixture['participantB'])->allows('view', $evaluationA))->toBeFalse()
        ->and(Gate::forUser($fixture['agentUser'])->allows('view', $evaluationA))->toBeFalse();

    $this->actingAs($fixture['participantB'])
        ->get(route('quality.evaluations.show', $evaluationA->id))
        ->assertForbidden();

    $this->actingAs($fixture['agentUser'])
        ->get(route('quality.evaluations.result', $evaluationA->id))
        ->assertForbidden();

    app(SaveCalibrationParticipantEvaluationDraftAction::class)->execute(
        $participantA,
        $fixture['participantB']->id,
        [$fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple']],
    );
})->throws(AuthorizationException::class);

it('bloquea evaluación a retirados observadores y sesiones no iniciadas', function () {
    $fixture = calibrationEvaluationFixture();
    $observer = calibrationParticipantFor($fixture, $fixture['observer']);

    expect(Gate::forUser($fixture['observer'])->allows('startEvaluation', $observer))->toBeFalse();

    $withdrawn = calibrationParticipantFor($fixture, $fixture['participantB']);
    app(WithdrawCalibrationParticipantAction::class)->execute($withdrawn);

    expect(Gate::forUser($fixture['participantB'])->allows('startEvaluation', $withdrawn->fresh()))->toBeFalse();

    $draftSession = CalibrationSession::findOrFail($fixture['session']->id);
    $draftSession->update(['status' => CalibrationSessionStatus::Scheduled]);

    $this->actingAs($fixture['participantA'])
        ->get(route('quality.calibrations.evaluate', $draftSession->id))
        ->assertForbidden();
});

it('no notifica al agente ni modifica la evaluación operativa original', function () {
    Notification::fake();
    $fixture = calibrationEvaluationFixture();
    $originalScore = $fixture['sourceEvaluation']->score_final;
    $originalStatus = $fixture['sourceEvaluation']->status;
    $originalScores = $fixture['sourceEvaluation']->scores()->count();

    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );

    expect($fixture['sourceEvaluation']->fresh()->score_final)->toBe($originalScore)
        ->and($fixture['sourceEvaluation']->fresh()->status)->toBe($originalStatus)
        ->and($fixture['sourceEvaluation']->scores()->count())->toBe($originalScores)
        ->and($evaluation->id)->not->toBe($fixture['sourceEvaluation']->id);

    Notification::assertCount(0);
});
it('inicia y finaliza desde EvaluationStation con contexto de calibración', function () {
    $fixture = calibrationEvaluationFixture();
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);

    Livewire::actingAs($fixture['participantA'])
        ->test(EvaluationStation::class, ['evaluation' => $evaluation])
        ->set("answers.{$fixture['criteriaVersionOne']->id}.respuesta", 'cumple')
        ->set("answers.{$fixture['criteriaVersionTwo']->id}.respuesta", 'cumple')
        ->call('saveDraft')
        ->assertHasNoErrors();

    Livewire::actingAs($fixture['participantA'])
        ->test(EvaluationStation::class, ['evaluation' => $evaluation->fresh()])
        ->set("answers.{$fixture['criteriaVersionOne']->id}.respuesta", 'cumple')
        ->set("answers.{$fixture['criteriaVersionTwo']->id}.respuesta", 'cumple')
        ->call('finalize')
        ->assertRedirect(route('quality.calibrations.show', $fixture['session']->id));
});

it('aplica parcial y no aplica con las reglas del Core QA', function () {
    $fixture = calibrationEvaluationFixture();
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    $result = app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'parcial'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'no_aplica'],
        ],
    );

    expect($result->evaluation->score_base)->toBe(50)
        ->and($result->evaluation->score_final)->toBe(50)
        ->and($result->evaluation->max_score_applicable)->toBe(10)
        ->and($evaluation->scores()->where('respuesta', 'no_aplica')->count())->toBe(1);
});

it('bloquea a facilitador y auditor para modificar evaluaciones ajenas', function () {
    $fixture = calibrationEvaluationFixture();
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    expect(Gate::forUser($fixture['facilitator'])->allows('view', $evaluation))->toBeTrue()
        ->and(Gate::forUser($fixture['facilitator'])->allows('evaluate', $evaluation))->toBeFalse()
        ->and(Gate::forUser($fixture['facilitator'])->allows('saveEvaluation', $participant))->toBeFalse();

    app(SaveCalibrationParticipantEvaluationDraftAction::class)->execute(
        $participant,
        $fixture['facilitator']->id,
        [$fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple']],
    );
})->throws(AuthorizationException::class);

it('marca readiness inválida si la evaluación no está asociada al participante', function () {
    $fixture = calibrationEvaluationFixture();
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );

    $participant->fresh()->update(['evaluation_id' => null]);

    $readiness = app(CheckCalibrationSessionSubmissionReadinessAction::class)->execute($fixture['session']->fresh());

    expect($readiness['ready'])->toBeFalse()
        ->and($readiness['invalid'])->toHaveKey($participant->id);
});

it('redirige al iniciar desde la sesión y muestra la evaluación en la estación', function () {
    $fixture = calibrationEvaluationFixture();

    $response = $this->actingAs($fixture['participantA'])->get(
        route('quality.calibrations.evaluate', $fixture['session']->id),
    );

    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);
    $response->assertRedirect(route('quality.evaluations.show', $participant->evaluation_id));

    $this->actingAs($fixture['participantA'])
        ->get(route('quality.evaluations.show', $participant->evaluation_id))
        ->assertOk()
        ->assertSee('Evaluación individual de calibración')
        ->assertSee($fixture['session']->code);
});

it('no contabiliza evaluaciones de calibración en el dashboard operativo', function () {
    $fixture = calibrationEvaluationFixture();
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );

    $dashboard = app(BuildQualityDashboardAction::class)->execute([
        'date_from' => now()->startOfMonth()->toDateString(),
        'date_to' => now()->toDateString(),
        'queue_id' => $fixture['queue']->id,
    ]);

    expect($dashboard['completed'])->toBe(1)
        ->and($dashboard['average'])->toBe(80.0);
});

it('no permite generar feedback ni coaching desde una evaluación de calibración', function () {
    $fixture = calibrationEvaluationFixture();
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);

    app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );

    expect(Gate::forUser($fixture['facilitator'])->allows('create', [Feedback::class, $evaluation->fresh()]))->toBeFalse();

    app(CreateCoachingSessionAction::class)->execute(
        new CreateCoachingSessionDTO(
            evaluation_id: $evaluation->id,
            owner_id: $fixture['facilitator']->id,
            created_by: $fixture['facilitator']->id,
        ),
    );
})->throws(InvalidArgumentException::class);

it('marca readiness inválida cuando la evaluación usa otra versión del formulario', function () {
    $fixture = calibrationEvaluationFixture();
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $otherVersion = FormVersion::create([
        'form_id' => $fixture['form']->id,
        'version' => 2,
        'status' => 'published',
        'source' => 'test',
    ]);

    app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );
    $evaluation->update(['form_version_id' => $otherVersion->id]);

    $readiness = app(CheckCalibrationSessionSubmissionReadinessAction::class)->execute($fixture['session']->fresh());

    expect($readiness['ready'])->toBeFalse()
        ->and($readiness['invalid'])->not->toBeEmpty();
});

it('bloquea el inicio cuando la sesión está cancelada', function () {
    $fixture = calibrationEvaluationFixture();
    $fixture['session']->update(['status' => CalibrationSessionStatus::Cancelled]);

    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    app(StartCalibrationParticipantEvaluationAction::class)->execute(
        $fixture['session']->fresh(),
        $participant,
        $fixture['participantA']->id,
    );
})->throws(InvalidArgumentException::class);

it('registra auditoría de inicio borrador y entrega', function () {
    $fixture = calibrationEvaluationFixture();
    $evaluation = startCalibrationParticipantEvaluation($fixture, $fixture['participantA']);
    $participant = calibrationParticipantFor($fixture, $fixture['participantA']);

    app(SaveCalibrationParticipantEvaluationDraftAction::class)->execute(
        $participant,
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );

    app(FinalizeCalibrationParticipantEvaluationAction::class)->execute(
        $participant->fresh(),
        $fixture['participantA']->id,
        [
            $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
            $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
        ],
    );

    $actions = AuditLog::query()
        ->where('entity_type', Evaluation::class)
        ->where('entity_id', $evaluation->id)
        ->pluck('action')
        ->all();

    expect($actions)->toContain('created', 'draft_saved', 'submitted');
});

function completeCalibrationComparison(array $fixture): void
{
    finalizeCalibrationUser($fixture, $fixture['participantA'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
    ]);
    finalizeCalibrationUser($fixture, $fixture['participantB'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'no_cumple'],
    ]);
}

it('transiciona a reviewing cuando todos los requeridos entregaron', function () {
    $fixture = calibrationEvaluationFixture();
    completeCalibrationComparison($fixture);

    $session = app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);

    expect($session->status)->toBe(CalibrationSessionStatus::Reviewing)
        ->and($session->comparison_unlocked_at)->not->toBeNull();
});

it('no transiciona si falta una evaluación requerida', function () {
    $fixture = calibrationEvaluationFixture();
    finalizeCalibrationUser($fixture, $fixture['participantA'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
    ]);

    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);
})->throws(CalibrationComparisonNotAvailableException::class);

it('compara puntuaciones globales y criterios con dos evaluadores', function () {
    $fixture = calibrationEvaluationFixture();
    completeCalibrationComparison($fixture);
    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);

    $comparison = app(BuildCalibrationComparisonAction::class)->execute($fixture['session']->fresh());

    expect($comparison['evaluators'])->toHaveCount(2)
        ->and($comparison['score_metrics']['min'])->toBe(50)
        ->and($comparison['score_metrics']['max'])->toBe(100)
        ->and($comparison['score_metrics']['range'])->toBe(50)
        ->and($comparison['metrics']['exact_agreement'])->toBe(1)
        ->and($comparison['metrics']['response_divergent_criteria'])->toBe(1)
        ->and($comparison['metrics']['criteria_total'])->toBe(2);
});

it('identifica diferencias N/A', function () {
    $fixture = calibrationEvaluationFixture();
    finalizeCalibrationUser($fixture, $fixture['participantA'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
    ]);
    finalizeCalibrationUser($fixture, $fixture['participantB'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'no_aplica'],
    ]);
    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);

    $comparison = app(BuildCalibrationComparisonAction::class)->execute($fixture['session']->fresh());
    $criterion = collect($comparison['sections'][0]['criteria'])->firstWhere('criteria_version_id', $fixture['criteriaVersionTwo']->id);

    expect($comparison['metrics']['na_divergent_criteria'])->toBe(1)
        ->and($criterion['status'])->toBe('na_divergence')
        ->and(CalibrationDiscrepancy::where('calibration_session_id', $fixture['session']->id)->where('type', CalibrationDiscrepancyType::NaDivergence->value)->exists())->toBeTrue();
});

it('identifica divergencia de red flags', function () {
    $fixture = calibrationEvaluationFixture();
    finalizeCalibrationUser($fixture, $fixture['participantA'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
    ], [$fixture['redFlag']->id]);
    finalizeCalibrationUser($fixture, $fixture['participantB'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
    ]);
    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);

    $comparison = app(BuildCalibrationComparisonAction::class)->execute($fixture['session']->fresh());

    expect($comparison['metrics']['red_flag_divergences'])->toBe(1)
        ->and($comparison['red_flags'][0]['divergent'])->toBeTrue()
        ->and(CalibrationDiscrepancy::where('calibration_session_id', $fixture['session']->id)->where('type', CalibrationDiscrepancyType::RedFlagDivergence->value)->exists())->toBeTrue();
});

it('identifica diferencia de puntuación con respuesta coincidente', function () {
    $fixture = calibrationEvaluationFixture();
    completeCalibrationComparison($fixture);
    $participantB = calibrationParticipantFor($fixture, $fixture['participantB']);
    $participantB->evaluation->scores()
        ->where('criteria_version_id', $fixture['criteriaVersionOne']->id)
        ->update(['puntaje_obtenido' => 5]);

    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);
    $comparison = app(BuildCalibrationComparisonAction::class)->execute($fixture['session']->fresh());
    $criterion = collect($comparison['sections'][0]['criteria'])->firstWhere('criteria_version_id', $fixture['criteriaVersionOne']->id);

    expect($criterion['status'])->toBe('score_divergence')
        ->and(CalibrationDiscrepancy::where('calibration_session_id', $fixture['session']->id)->where('type', CalibrationDiscrepancyType::ScoreDivergence->value)->exists())->toBeTrue();
});

it('no crea discrepancias por diferencias solo de comentario', function () {
    $fixture = calibrationEvaluationFixture();
    finalizeCalibrationUser($fixture, $fixture['participantA'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple', 'comentario' => 'Comentario A'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple', 'comentario' => 'Comentario A2'],
    ]);
    finalizeCalibrationUser($fixture, $fixture['participantB'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple', 'comentario' => 'Comentario B'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple', 'comentario' => 'Comentario B2'],
    ]);
    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);

    expect(CalibrationDiscrepancy::where('calibration_session_id', $fixture['session']->id)->count())->toBe(0);
});

it('repite detección sin duplicar discrepancias', function () {
    $fixture = calibrationEvaluationFixture();
    completeCalibrationComparison($fixture);
    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);
    $count = CalibrationDiscrepancy::where('calibration_session_id', $fixture['session']->id)->count();

    app(DetectCalibrationDiscrepanciesAction::class)->execute($fixture['session']->fresh());

    expect(CalibrationDiscrepancy::where('calibration_session_id', $fixture['session']->id)->count())->toBe($count);
});

it('no persiste discrepancias cuando no puede comparar', function () {
    $fixture = calibrationEvaluationFixture();
    finalizeCalibrationUser($fixture, $fixture['participantA'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
    ]);

    try {
        app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);
    } catch (Throwable) {
        // La transición debe fallar sin persistir discrepancias.
    }

    expect(CalibrationDiscrepancy::where('calibration_session_id', $fixture['session']->id)->count())->toBe(0);
});

it('compara tres evaluadores y calcula media y mediana', function () {
    $fixture = calibrationEvaluationFixture();
    $third = User::factory()->create();
    $third->assignRole(Role::findByName('quality-evaluator', 'web'));

    CalibrationParticipant::create([
        'calibration_session_id' => $fixture['session']->id,
        'user_id' => $third->id,
        'role' => CalibrationParticipantRole::Evaluator,
        'status' => CalibrationParticipantStatus::Assigned,
        'assigned_at' => now(),
    ]);

    finalizeCalibrationUser($fixture, $fixture['participantA'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
    ]);
    finalizeCalibrationUser($fixture, $fixture['participantB'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'no_cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'no_cumple'],
    ]);
    finalizeCalibrationUser($fixture, $third, [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'parcial'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'parcial'],
    ]);

    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);
    $comparison = app(BuildCalibrationComparisonAction::class)->execute($fixture['session']->fresh());

    expect($comparison['evaluators'])->toHaveCount(3)
        ->and($comparison['score_metrics']['mean'])->toBe(50.0)
        ->and($comparison['score_metrics']['median'])->toBe(50.0);
});

it('protege la comparación y muestra la estación a gestión autorizada', function () {
    $fixture = calibrationEvaluationFixture();
    completeCalibrationComparison($fixture);
    $session = app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    $this->actingAs($fixture['participantA'])->get(route('quality.calibrations.compare', $session->id))->assertForbidden();
    $this->actingAs($fixture['agentUser'])->get(route('quality.calibrations.compare', $session->id))->assertForbidden();
    $this->actingAs($fixture['facilitator'])->get(route('quality.calibrations.compare', $session->id))->assertOk();
    $this->actingAs($auditor)->get(route('quality.calibrations.compare', $session->id))->assertOk();

    Livewire::actingAs($fixture['facilitator'])
        ->test(CalibrationCompare::class, ['session' => $session])
        ->assertOk()
        ->assertSee('Puntuaciones por evaluador')
        ->assertSee($fixture['participantA']->name);
});

it('la comparación no modifica las evaluaciones ni sus snapshots', function () {
    $fixture = calibrationEvaluationFixture();
    completeCalibrationComparison($fixture);
    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);

    $before = calibrationParticipantFor($fixture, $fixture['participantA'])->evaluation->scores()->orderBy('id')->get()->map->only(['id', 'respuesta', 'puntaje_obtenido', 'comentario', 'evidencia'])->all();

    app(BuildCalibrationComparisonAction::class)->execute($fixture['session']->fresh());

    $after = calibrationParticipantFor($fixture, $fixture['participantA'])->evaluation->scores()->orderBy('id')->get()->map->only(['id', 'respuesta', 'puntaje_obtenido', 'comentario', 'evidencia'])->all();

    expect($after)->toBe($before);
});

it('identifica divergencia de evidencia requerida', function () {
    $fixture = calibrationEvaluationFixture();
    FormCriterion::where('criteria_version_id', $fixture['criteriaVersionOne']->id)
        ->update(['evidence_required' => true]);

    finalizeCalibrationUser($fixture, $fixture['participantA'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple', 'evidencia' => 'https://evidencia.test/a'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
    ]);
    finalizeCalibrationUser($fixture, $fixture['participantB'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple', 'evidencia' => 'https://evidencia.test/b'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
    ]);

    $participantB = calibrationParticipantFor($fixture, $fixture['participantB']);
    $participantB->evaluation->scores()
        ->where('criteria_version_id', $fixture['criteriaVersionOne']->id)
        ->update(['evidencia' => null]);

    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);
    $comparison = app(BuildCalibrationComparisonAction::class)->execute($fixture['session']->fresh());
    $criterion = collect($comparison['sections'][0]['criteria'])->firstWhere('criteria_version_id', $fixture['criteriaVersionOne']->id);

    expect($criterion['evidence_divergence'])->toBeTrue()
        ->and($comparison['metrics']['evidence_divergent_criteria'])->toBe(1)
        ->and(CalibrationDiscrepancy::where('calibration_session_id', $fixture['session']->id)->where('type', CalibrationDiscrepancyType::EvidenceDivergence->value)->exists())->toBeTrue();
});

it('es idempotente al habilitar comparación dos veces', function () {
    $fixture = calibrationEvaluationFixture();
    completeCalibrationComparison($fixture);

    $first = app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);
    $count = CalibrationDiscrepancy::where('calibration_session_id', $first->id)->count();
    $second = app(TransitionCalibrationSessionToReviewingAction::class)->execute($first->fresh());

    expect($second->status)->toBe(CalibrationSessionStatus::Reviewing)
        ->and($second->id)->toBe($first->id)
        ->and(CalibrationDiscrepancy::where('calibration_session_id', $first->id)->count())->toBe($count);
});

it('habilita la comparación desde el detalle de la sesión', function () {
    $fixture = calibrationEvaluationFixture();
    completeCalibrationComparison($fixture);

    Livewire::actingAs($fixture['facilitator'])
        ->test(CalibrationShow::class, ['session' => $fixture['session']])
        ->call('enableComparison')
        ->assertHasNoErrors()
        ->assertRedirect(route('quality.calibrations.compare', $fixture['session']->id));

    expect($fixture['session']->fresh()->status)->toBe(CalibrationSessionStatus::Reviewing);
});

it('bloquea la comparación antes de habilitarla', function () {
    $fixture = calibrationEvaluationFixture();
    completeCalibrationComparison($fixture);

    $this->actingAs($fixture['facilitator'])
        ->get(route('quality.calibrations.compare', $fixture['session']->id))
        ->assertForbidden();
});

it('marca criterios incompletos sin tratarlos como concordancia', function () {
    $fixture = calibrationEvaluationFixture();
    completeCalibrationComparison($fixture);

    $participantB = calibrationParticipantFor($fixture, $fixture['participantB']);
    $participantB->evaluation->scores()
        ->where('criteria_version_id', $fixture['criteriaVersionTwo']->id)
        ->delete();

    app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);
    $comparison = app(BuildCalibrationComparisonAction::class)->execute($fixture['session']->fresh());
    $criterion = collect($comparison['sections'][0]['criteria'])->firstWhere('criteria_version_id', $fixture['criteriaVersionTwo']->id);

    expect($criterion['comparable'])->toBeFalse()
        ->and($criterion['exact_agreement'])->toBeFalse()
        ->and($criterion['status'])->toBe('incomplete')
        ->and($comparison['metrics']['incomplete_criteria'])->toBe(1)
        ->and(CalibrationDiscrepancy::where('calibration_session_id', $fixture['session']->id)->where('criteria_version_id', $fixture['criteriaVersionTwo']->id)->exists())->toBeFalse();
});
