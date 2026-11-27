<?php

declare(strict_types=1);

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Calibrations\BuildCalibrationResultAction;
use App\Modules\QualityModule\Actions\Calibrations\CloseCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\CreateCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\FinalizeCalibrationParticipantEvaluationAction;
use App\Modules\QualityModule\Actions\Calibrations\RecordCalibrationAgreementAction;
use App\Modules\QualityModule\Actions\Calibrations\RecordCalibrationAgreementStanceAction;
use App\Modules\QualityModule\Actions\Calibrations\RecordCalibrationDiscussionEntryAction;
use App\Modules\QualityModule\Actions\Calibrations\RecordCalibrationRecommendationAction;
use App\Modules\QualityModule\Actions\Calibrations\ResolveCalibrationDiscrepancyAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationDiscrepancyDiscussionAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationParticipantEvaluationAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\TransitionCalibrationSessionToReviewingAction;
use App\Modules\QualityModule\Actions\Calibrations\UpdateCalibrationAgreementAction;
use App\Modules\QualityModule\Actions\Calibrations\UpdateCalibrationRecommendationAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\DTOs\CloseCalibrationSessionDTO;
use App\Modules\QualityModule\DTOs\CreateCalibrationSessionDTO;
use App\Modules\QualityModule\DTOs\RecordCalibrationAgreementDTO;
use App\Modules\QualityModule\DTOs\RecordCalibrationAgreementStanceDTO;
use App\Modules\QualityModule\DTOs\RecordCalibrationDiscussionEntryDTO;
use App\Modules\QualityModule\DTOs\RecordCalibrationRecommendationDTO;
use App\Modules\QualityModule\DTOs\ResolveCalibrationDiscrepancyDTO;
use App\Modules\QualityModule\DTOs\UpdateCalibrationAgreementDTO;
use App\Modules\QualityModule\DTOs\UpdateCalibrationRecommendationDTO;
use App\Modules\QualityModule\Enums\CalibrationDiscussionEntryType;
use App\Modules\QualityModule\Enums\CalibrationOutcome;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationRecommendationPriority;
use App\Modules\QualityModule\Enums\CalibrationRecommendationStatus;
use App\Modules\QualityModule\Enums\CalibrationRecommendationType;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\CalibrationStance;
use App\Modules\QualityModule\Enums\EvaluationAnswer;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Livewire\CalibrationReview;
use App\Modules\QualityModule\Livewire\CalibrationShow;
use App\Modules\QualityModule\Models\CalibrationAgreement;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationResult;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormRedFlag;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

function calibrationClosureFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_CLOSE_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create(['code' => 'QA-CLOSE-'.uniqid(), 'name' => 'Calibration Closure Form', 'is_active' => true]);
    $version = FormVersion::create([
        'form_id' => $form->id,
        'version' => 1,
        'status' => 'draft',
        'source' => 'test',
    ]);
    $section = FormSection::create(['form_version_id' => $version->id, 'name' => 'General', 'orden' => 1]);

    $criteriaOne = Criteria::create(['code' => 'CLOSE-1-'.uniqid()]);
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

    $criteriaTwo = Criteria::create(['code' => 'CLOSE-2-'.uniqid()]);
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
    FormRedFlag::create(['form_version_id' => $version->id, 'red_flag_criteria_id' => $redFlag->id]);

    $published = app(PublishFormVersionAction::class)->execute($version);

    QueueConfiguration::create([
        'queue_id' => $queue->id,
        'form_version_id' => $published->id,
        'is_active' => true,
    ]);

    $team = Team::create(['name' => 'Calibration Closure Team '.uniqid(), 'is_active' => true]);
    $agentUser = User::factory()->create();
    $employee = Employee::factory()->create(['team_id' => $team->id, 'user_id' => $agentUser->id]);

    $sourceEvaluator = User::factory()->create();
    $sourceEvaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $call = CallRecord::create([
        'cisco_call_id' => 'cal-close-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0505',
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
        title: 'Calibración de cierre',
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
        'queue', 'form', 'version', 'section', 'published', 'criteriaVersionOne', 'criteriaVersionTwo', 'redFlag',
        'team', 'agentUser', 'employee', 'call', 'sourceEvaluation', 'facilitator',
        'participantA', 'participantB', 'observer', 'session',
    );
}

function finalizeCalibrationClosureUser(array $fixture, User $user, array $answers): void
{
    $participant = $fixture['session']->participants()->where('user_id', $user->id)->firstOrFail();

    app(StartCalibrationParticipantEvaluationAction::class)->execute($fixture['session'], $participant, $user->id);
    app(FinalizeCalibrationParticipantEvaluationAction::class)->execute($participant->fresh(), $user->id, $answers);
}

function calibrationClosureUnderReview(): array
{
    $fixture = calibrationClosureFixture();

    finalizeCalibrationClosureUser($fixture, $fixture['participantA'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'cumple'],
    ]);
    finalizeCalibrationClosureUser($fixture, $fixture['participantB'], [
        $fixture['criteriaVersionOne']->id => ['respuesta' => 'cumple'],
        $fixture['criteriaVersionTwo']->id => ['respuesta' => 'no_cumple'],
    ]);

    $fixture['session'] = app(TransitionCalibrationSessionToReviewingAction::class)->execute($fixture['session']);
    $fixture['session'] = $fixture['session']->fresh()->load('participants.user', 'discrepancies.entries', 'agreements.stances', 'recommendations');

    return $fixture;
}

function calibrationClosureDiscrepancy(array $fixture): CalibrationDiscrepancy
{
    return $fixture['session']->discrepancies()->firstOrFail();
}

function closeCalibrationAs(User $user, CalibrationSession $session, ?CloseCalibrationSessionDTO $dto = null): CalibrationResult
{
    return app(CloseCalibrationSessionAction::class)->execute(
        $session,
        $dto ?? new CloseCalibrationSessionDTO(conclusions: 'Conclusión documentada.'),
    );
}

it('inicia la discusión y registra una postura individual', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['participantA']);

    app(StartCalibrationDiscrepancyDiscussionAction::class)->execute($fixture['session'], $discrepancy);
    $discrepancy->refresh();

    expect($discrepancy->status->value)->toBe('discussed')
        ->and($discrepancy->discussion_started_at)->not->toBeNull();

    app(RecordCalibrationDiscussionEntryAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new RecordCalibrationDiscussionEntryDTO(
            entryType: CalibrationDiscussionEntryType::Position,
            body: 'Considero que el cierre no cumple.',
            participantId: $fixture['session']->participants()->where('user_id', $fixture['participantA']->id)->value('id'),
        ),
    );

    expect($discrepancy->entries()->count())->toBe(2)
        ->and($discrepancy->entries()->latest('id')->first()->body)->toContain('cierre no cumple');
});

it('impide que un observador intervenga en la discusión', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['observer']);

    app(StartCalibrationDiscrepancyDiscussionAction::class)->execute($fixture['session'], $discrepancy);
})->throws(AuthorizationException::class);

it('exige un acuerdo de consenso para cerrar una discrepancia resuelta por consenso', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::Consensus,
            resolution: 'El cierre se interpreta como cumple.',
            justification: 'El criterio exige confirmar la gestión antes de finalizar.',
        ),
    );

    closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());
})->throws(InvalidArgumentException::class);

it('cierra una calibración con discrepancia no resuelta y justificación', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::NoConsensus,
            resolution: 'No se logró una interpretación compartida.',
            justification: 'Los evaluadores mantienen lecturas distintas del cierre.',
        ),
    );

    $result = closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());

    expect($result)->toBeInstanceOf(CalibrationResult::class)
        ->and($result->snapshot['counts']['discrepancies_unresolved'])->toBe(1)
        ->and($result->consensus_score)->toBeNull()
        ->and($fixture['session']->fresh()->status)->toBe(CalibrationSessionStatus::Completed);
});

it('no cierra con una discrepancia sin desenlace', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());

    expect($fixture['session']->fresh()->status)->toBe(CalibrationSessionStatus::Reviewing);
})->throws(InvalidArgumentException::class);

it('registra acuerdos con posturas explícitas y no asume aceptación', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::NoConsensus,
            resolution: 'Se documenta la diferencia.',
            justification: 'No hubo interpretación compartida.',
        ),
    );

    $agreement = app(RecordCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationAgreementDTO(
            outcome: CalibrationOutcome::NoConsensus,
            interpretation: 'El cierre admite dos lecturas.',
            justification: 'La evidencia no permite una única interpretación.',
            criteriaVersionId: $fixture['criteriaVersionTwo']->id,
            discrepancyIds: [$discrepancy->id],
        ),
    );

    closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());
})->throws(InvalidArgumentException::class);

it('permite cerrar un acuerdo sin consenso con un desacuerdo justificado', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::NoConsensus,
            resolution: 'Se documenta la diferencia.',
            justification: 'No hubo interpretación compartida.',
        ),
    );

    $agreement = app(RecordCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationAgreementDTO(
            outcome: CalibrationOutcome::NoConsensus,
            interpretation: 'El cierre admite dos lecturas.',
            justification: 'La evidencia no permite una única interpretación.',
            criteriaVersionId: $fixture['criteriaVersionTwo']->id,
            discrepancyIds: [$discrepancy->id],
        ),
    );

    $participantA = $fixture['session']->participants()->where('user_id', $fixture['participantA']->id)->firstOrFail();
    $participantB = $fixture['session']->participants()->where('user_id', $fixture['participantB']->id)->firstOrFail();

    app(RecordCalibrationAgreementStanceAction::class)->execute(
        $fixture['session'],
        $agreement,
        new RecordCalibrationAgreementStanceDTO($participantA->id, CalibrationStance::Accepts),
    );
    app(RecordCalibrationAgreementStanceAction::class)->execute(
        $fixture['session'],
        $agreement,
        new RecordCalibrationAgreementStanceDTO($participantB->id, CalibrationStance::Disagrees, 'La evidencia muestra lo contrario.'),
    );

    $result = closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());

    expect($result->snapshot['agreements'][0]['stances'])->toHaveCount(2)
        ->and($result->snapshot['agreements'][0]['outcome'])->toBe('no_consensus');
});

it('no permite registrar desacuerdo en un acuerdo de consenso', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    $agreement = app(RecordCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationAgreementDTO(
            outcome: CalibrationOutcome::Consensus,
            interpretation: 'El criterio se interpreta como cumple.',
            justification: 'El criterio exige verificar la identidad.',
            criteriaVersionId: $fixture['criteriaVersionOne']->id,
        ),
    );

    $participantA = $fixture['session']->participants()->where('user_id', $fixture['participantA']->id)->firstOrFail();

    app(RecordCalibrationAgreementStanceAction::class)->execute(
        $fixture['session'],
        $agreement,
        new RecordCalibrationAgreementStanceDTO($participantA->id, CalibrationStance::Disagrees, 'No comparto la interpretación.'),
    );
})->throws(InvalidArgumentException::class);

it('impide que un participante registre la postura de otro', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    $agreement = app(RecordCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationAgreementDTO(
            outcome: CalibrationOutcome::Consensus,
            interpretation: 'El criterio se interpreta como cumple.',
            justification: 'El criterio exige verificar la identidad.',
            criteriaVersionId: $fixture['criteriaVersionOne']->id,
        ),
    );

    $participantB = $fixture['session']->participants()->where('user_id', $fixture['participantB']->id)->firstOrFail();
    $this->actingAs($fixture['participantA']);

    app(RecordCalibrationAgreementStanceAction::class)->execute(
        $fixture['session'],
        $agreement,
        new RecordCalibrationAgreementStanceDTO($participantB->id, CalibrationStance::Accepts),
    );
})->throws(AuthorizationException::class);

it('exige una recomendación vinculada para un desenlace de seguimiento', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::FollowUpRequired,
            resolution: 'Se requiere revisar el criterio.',
            justification: 'La interpretación no está suficientemente definida.',
        ),
    );

    closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());
})->throws(InvalidArgumentException::class);

it('cierra con una recomendación de seguimiento vinculada', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::FollowUpRequired,
            resolution: 'Se requiere revisar el criterio.',
            justification: 'La interpretación no está suficientemente definida.',
        ),
    );

    $recommendation = app(RecordCalibrationRecommendationAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationRecommendationDTO(
            type: CalibrationRecommendationType::CriterionClarification,
            title: 'Aclarar criterio de cierre',
            description: 'Actualizar la instrucción del criterio de cierre.',
            priority: CalibrationRecommendationPriority::High,
            criteriaVersionId: $fixture['criteriaVersionTwo']->id,
            discrepancyIds: [$discrepancy->id],
        ),
    );

    $result = closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());

    expect($recommendation->id)->not->toBeNull()
        ->and($result->snapshot['recommendations'][0]['title'])->toBe('Aclarar criterio de cierre')
        ->and($result->snapshot['discrepancies'][0]['resolution_type'])->toBe('follow_up_required');
});

it('congela el resultado y hace el cierre idempotente', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::NoConsensus,
            resolution: 'Sin consenso.',
            justification: 'Desacuerdo documentado.',
        ),
    );

    $first = closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());
    $second = closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());

    expect($second->id)->toBe($first->id)
        ->and(CalibrationResult::where('calibration_session_id', $fixture['session']->id)->count())->toBe(1)
        ->and($first->frozen_at)->not->toBeNull()
        ->and($fixture['session']->fresh()->completed_at)->not->toBeNull()
        ->and($fixture['session']->fresh()->closed_by)->toBe($fixture['facilitator']->id)
        ->and(AuditLog::where('action', 'closed')->exists())->toBeTrue();
});

it('conserva puntuaciones individuales y no usa la media como consenso', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    $before = $fixture['session']->participants()
        ->with('evaluation.scores')
        ->get()
        ->map(fn ($participant) => $participant->evaluation?->scores->map->only(['id', 'respuesta', 'puntaje_obtenido'])->all())
        ->all();

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::NoConsensus,
            resolution: 'Sin consenso.',
            justification: 'Desacuerdo documentado.',
        ),
    );

    $result = closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());
    $after = $fixture['session']->participants()
        ->with('evaluation.scores')
        ->get()
        ->map(fn ($participant) => $participant->evaluation?->scores->map->only(['id', 'respuesta', 'puntaje_obtenido'])->all())
        ->all();

    expect($after)->toBe($before)
        ->and($result->snapshot['comparison']['evaluators'])->toHaveCount(2)
        ->and($result->snapshot['consensus']['score'])->toBeNull()
        ->and($result->snapshot['consensus']['is_automatic_mean'])->toBeFalse()
        ->and($result->snapshot['comparison']['evaluators'][0]['score_final'])->not->toBeNull();
});

it('expone la revisión y el resultado a los roles autorizados', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::NoConsensus,
            resolution: 'Sin consenso.',
            justification: 'Desacuerdo documentado.',
        ),
    );
    closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    $this->actingAs($fixture['participantA'])
        ->get(route('quality.calibrations.show', $fixture['session']->id))
        ->assertOk();

    $this->actingAs($auditor)
        ->get(route('quality.calibrations.show', $fixture['session']->id))
        ->assertOk();

    $this->actingAs($fixture['agentUser'])
        ->get(route('quality.calibrations.show', $fixture['session']->id))
        ->assertForbidden();

    Livewire::actingAs($fixture['participantA'])
        ->test(CalibrationReview::class, ['session' => $fixture['session']->fresh()])
        ->assertOk()
        ->assertSee('Resultado congelado');

    Livewire::actingAs($fixture['agentUser'])
        ->test(CalibrationReview::class, ['session' => $fixture['session']->fresh()])
        ->assertForbidden();
});

it('muestra la revisión integrada en el detalle de la sesión', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    Livewire::test(CalibrationShow::class, ['session' => $fixture['session']])
        ->assertOk()
        ->assertSee('Discrepancias')
        ->assertSee('Registrar acuerdo')
        ->assertSee('Cerrar calibración');
});

it('construye la vista previa sin persistir el resultado', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    $preview = app(BuildCalibrationResultAction::class)->execute($fixture['session']);

    expect($preview['session']['id'])->toBe($fixture['session']->id)
        ->and(CalibrationResult::where('calibration_session_id', $fixture['session']->id)->exists())->toBeFalse()
        ->and($preview['consensus']['score'])->toBeNull()
        ->and($preview['comparison']['evaluators'])->toHaveCount(2);
});

it('cierra un consenso con acuerdo y puntuación consensuada justificada', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::Consensus,
            resolution: 'El cierre se considera cumple.',
            justification: 'La evidencia confirma que la gestión se completó.',
        ),
    );

    $agreement = app(RecordCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationAgreementDTO(
            outcome: CalibrationOutcome::Consensus,
            interpretation: 'El cierre cumple cuando existe confirmación previa.',
            justification: 'El estándar exige confirmar la gestión antes de finalizar.',
            criteriaVersionId: $fixture['criteriaVersionTwo']->id,
            agreedAnswer: EvaluationAnswer::Cumple,
            discrepancyIds: [$discrepancy->id],
        ),
    );

    $participantA = $fixture['session']->participants()->where('user_id', $fixture['participantA']->id)->firstOrFail();

    app(RecordCalibrationAgreementStanceAction::class)->execute(
        $fixture['session'],
        $agreement,
        new RecordCalibrationAgreementStanceDTO($participantA->id, CalibrationStance::Accepts),
    );

    $result = closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh(), new CloseCalibrationSessionDTO(
        consensusScore: 85,
        consensusJustification: 'Puntuación consensuada por el grupo tras revisar la evidencia.',
        summary: 'Consenso documentado.',
        conclusions: 'Se aclara la interpretación del cierre.',
    ));

    expect($result->consensus_score)->toBe(85)
        ->and($result->snapshot['consensus']['score'])->toBe(85)
        ->and($result->snapshot['agreements'][0]['outcome'])->toBe('consensus')
        ->and($result->snapshot['counts']['discrepancies_resolved'])->toBe(1)
        ->and($result->snapshot['comparison']['score_metrics']['mean'])->not->toBe(85);
});

it('cierra con una decisión justificada del facilitador', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::FacilitatorDecision,
            resolution: 'El facilitador determina que el cierre cumple.',
            justification: 'La evidencia disponible confirma la gestión y el estándar lo permite.',
        ),
    );

    $result = closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());

    expect($result->snapshot['discrepancies'][0]['resolution_type'])->toBe('facilitator_decision')
        ->and($fixture['session']->fresh()->status)->toBe(CalibrationSessionStatus::Completed);
});

it('exige justificación cuando se registra una puntuación consensuada', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::NoConsensus,
            resolution: 'Sin consenso.',
            justification: 'Desacuerdo documentado.',
        ),
    );

    closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh(), new CloseCalibrationSessionDTO(
        consensusScore: 80,
    ));
})->throws(InvalidArgumentException::class);

it('bloquea la discusión después del cierre', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::NoConsensus,
            resolution: 'Sin consenso.',
            justification: 'Desacuerdo documentado.',
        ),
    );
    closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());

    $this->actingAs($fixture['participantA']);
    app(StartCalibrationDiscrepancyDiscussionAction::class)->execute($fixture['session']->fresh(), $discrepancy->fresh());
})->throws(AuthorizationException::class);

it('registra un acuerdo desde el componente de revisión', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    Livewire::test(CalibrationReview::class, ['session' => $fixture['session']])
        ->set('agreementOutcome', CalibrationOutcome::FacilitatorDecision->value)
        ->set('agreementCriteriaVersionId', $fixture['criteriaVersionOne']->id)
        ->set('agreementFormSectionId', $fixture['section']->id)
        ->set('agreementInterpretation', 'La apertura se interpreta como cumple.')
        ->set('agreementJustification', 'El facilitador documenta la interpretación del estándar.')
        ->set('agreementObservations', 'Observación desde la interfaz.')
        ->call('recordAgreement')
        ->assertHasNoErrors();

    expect(CalibrationAgreement::where('calibration_session_id', $fixture['session']->id)->count())->toBe(1)
        ->and(CalibrationAgreement::first()->form_section_id)->toBe($fixture['section']->id);
});

it('permite al participante registrar su propia postura', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    $agreement = app(RecordCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationAgreementDTO(
            outcome: CalibrationOutcome::Consensus,
            interpretation: 'El criterio se interpreta como cumple.',
            justification: 'El estándar exige verificar la gestión.',
            criteriaVersionId: $fixture['criteriaVersionOne']->id,
        ),
    );

    $participantA = $fixture['session']->participants()->where('user_id', $fixture['participantA']->id)->firstOrFail();
    $this->actingAs($fixture['participantA']);

    $stance = app(RecordCalibrationAgreementStanceAction::class)->execute(
        $fixture['session'],
        $agreement,
        new RecordCalibrationAgreementStanceDTO($participantA->id, CalibrationStance::Accepts),
    );

    expect($stance->calibration_participant_id)->toBe($participantA->id)
        ->and($stance->stance)->toBe(CalibrationStance::Accepts)
        ->and($stance->recorded_by)->toBe($fixture['participantA']->id);
});

it('impide que un evaluador registre acuerdos', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['participantA']);

    app(RecordCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationAgreementDTO(
            outcome: CalibrationOutcome::Consensus,
            interpretation: 'Intento de acuerdo.',
            justification: 'Sin permiso para registrar acuerdos.',
        ),
    );
})->throws(AuthorizationException::class);

it('registra y actualiza el seguimiento de una recomendación', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    $recommendation = app(RecordCalibrationRecommendationAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationRecommendationDTO(
            type: CalibrationRecommendationType::CriterionClarification,
            title: 'Aclarar criterio de cierre',
            description: 'Actualizar la instrucción del criterio.',
            priority: CalibrationRecommendationPriority::Medium,
            status: CalibrationRecommendationStatus::InReview,
            followUpUserId: $fixture['participantA']->id,
            followUpAt: '2026-12-15 10:00:00',
            observations: 'Seguimiento inicial.',
        ),
    );

    $updated = app(UpdateCalibrationRecommendationAction::class)->execute(
        $fixture['session'],
        $recommendation,
        new UpdateCalibrationRecommendationDTO(
            status: CalibrationRecommendationStatus::Addressed,
            priority: CalibrationRecommendationPriority::High,
            followUpUserId: $fixture['participantB']->id,
            followUpAt: '2026-12-20 09:00:00',
            observations: 'Instrucción actualizada y validada.',
        ),
    );

    expect($updated->status)->toBe(CalibrationRecommendationStatus::Addressed)
        ->and($updated->priority)->toBe(CalibrationRecommendationPriority::High)
        ->and($updated->follow_up_user_id)->toBe($fixture['participantB']->id)
        ->and($updated->follow_up_at?->format('Y-m-d H:i'))->toBe('2026-12-20 09:00')
        ->and($updated->observations)->toBe('Instrucción actualizada y validada.')
        ->and(AuditLog::where('entity_id', $recommendation->id)->where('action', 'updated')->exists())->toBeTrue();
});

it('rechaza transiciones inválidas de recomendaciones', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    $recommendation = app(RecordCalibrationRecommendationAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationRecommendationDTO(
            type: CalibrationRecommendationType::EvaluatorTraining,
            title: 'Formación de cierre',
            description: 'Reforzar la interpretación del cierre.',
            priority: CalibrationRecommendationPriority::High,
            status: CalibrationRecommendationStatus::Addressed,
        ),
    );

    app(UpdateCalibrationRecommendationAction::class)->execute(
        $fixture['session'],
        $recommendation,
        new UpdateCalibrationRecommendationDTO(
            status: CalibrationRecommendationStatus::Open,
            priority: CalibrationRecommendationPriority::High,
        ),
    );
})->throws(InvalidArgumentException::class);

it('registra sección y observaciones en acuerdos y permite actualizarlos', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    $agreement = app(RecordCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationAgreementDTO(
            outcome: CalibrationOutcome::FacilitatorDecision,
            interpretation: 'El cierre se interpreta como cumple.',
            justification: 'La evidencia confirma la gestión.',
            criteriaVersionId: $fixture['criteriaVersionTwo']->id,
            formSectionId: $fixture['section']->id,
            observations: 'Observación inicial.',
        ),
    );

    expect($agreement->form_section_id)->toBe($fixture['section']->id)
        ->and($agreement->observations)->toBe('Observación inicial.');

    $updated = app(UpdateCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        $agreement,
        new UpdateCalibrationAgreementDTO(
            outcome: CalibrationOutcome::FacilitatorDecision,
            interpretation: 'El cierre cumple con confirmación previa.',
            justification: 'La evidencia y el estándar lo confirman.',
            criteriaVersionId: $fixture['criteriaVersionTwo']->id,
            formSectionId: $fixture['section']->id,
            observations: 'Observación actualizada.',
        ),
    );

    expect($updated->interpretation)->toContain('confirmación previa')
        ->and($updated->observations)->toBe('Observación actualizada.')
        ->and(AuditLog::where('entity_id', $agreement->id)->where('action', 'updated')->exists())->toBeTrue();
});

it('incluye seguimiento y sección en el resultado congelado', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::NoConsensus,
            resolution: 'Sin consenso.',
            justification: 'Desacuerdo documentado.',
        ),
    );

    $agreement = app(RecordCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationAgreementDTO(
            outcome: CalibrationOutcome::NoConsensus,
            interpretation: 'Se documenta la diferencia.',
            justification: 'No hubo interpretación compartida.',
            criteriaVersionId: $fixture['criteriaVersionTwo']->id,
            formSectionId: $fixture['section']->id,
            observations: 'Observación del acuerdo.',
        ),
    );

    $participantA = $fixture['session']->participants()->where('user_id', $fixture['participantA']->id)->firstOrFail();
    $participantB = $fixture['session']->participants()->where('user_id', $fixture['participantB']->id)->firstOrFail();
    app(RecordCalibrationAgreementStanceAction::class)->execute(
        $fixture['session'],
        $agreement,
        new RecordCalibrationAgreementStanceDTO($participantA->id, CalibrationStance::Accepts),
    );
    app(RecordCalibrationAgreementStanceAction::class)->execute(
        $fixture['session'],
        $agreement,
        new RecordCalibrationAgreementStanceDTO($participantB->id, CalibrationStance::Disagrees, 'La evidencia no es concluyente.'),
    );

    $recommendation = app(RecordCalibrationRecommendationAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationRecommendationDTO(
            type: CalibrationRecommendationType::InstructionsUpdate,
            title: 'Actualizar instrucciones',
            description: 'Documentar la interpretación del cierre.',
            priority: CalibrationRecommendationPriority::Medium,
            followUpAt: '2026-12-31 12:00:00',
            observations: 'Seguimiento programado.',
        ),
    );

    $result = closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());

    expect($result->snapshot['counts']['evaluations_valid'])->toBe(2)
        ->and($result->snapshot['counts']['criteria_comparable'])->toBe(2)
        ->and($result->snapshot['agreements'][0]['form_section_name'])->toBe('General')
        ->and($result->snapshot['agreements'][0]['observations'])->toBe('Observación del acuerdo.')
        ->and($result->snapshot['recommendations'][0]['follow_up_at'])->not->toBeNull()
        ->and($result->snapshot['recommendations'][0]['observations'])->toBe('Seguimiento programado.')
        ->and($recommendation->follow_up_at)->not->toBeNull();
});

it('bloquea la actualización de acuerdos y recomendaciones después del cierre', function () {
    $fixture = calibrationClosureUnderReview();
    $discrepancy = calibrationClosureDiscrepancy($fixture);
    $this->actingAs($fixture['facilitator']);

    app(ResolveCalibrationDiscrepancyAction::class)->execute(
        $fixture['session'],
        $discrepancy,
        new ResolveCalibrationDiscrepancyDTO(
            outcome: CalibrationOutcome::NoConsensus,
            resolution: 'Sin consenso.',
            justification: 'Desacuerdo documentado.',
        ),
    );

    $agreement = app(RecordCalibrationAgreementAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationAgreementDTO(
            outcome: CalibrationOutcome::NoConsensus,
            interpretation: 'Se documenta la diferencia.',
            justification: 'No hubo interpretación compartida.',
            criteriaVersionId: $fixture['criteriaVersionTwo']->id,
            formSectionId: $fixture['section']->id,
        ),
    );

    $participantA = $fixture['session']->participants()->where('user_id', $fixture['participantA']->id)->firstOrFail();
    $participantB = $fixture['session']->participants()->where('user_id', $fixture['participantB']->id)->firstOrFail();
    app(RecordCalibrationAgreementStanceAction::class)->execute(
        $fixture['session'],
        $agreement,
        new RecordCalibrationAgreementStanceDTO($participantA->id, CalibrationStance::Accepts),
    );
    app(RecordCalibrationAgreementStanceAction::class)->execute(
        $fixture['session'],
        $agreement,
        new RecordCalibrationAgreementStanceDTO($participantB->id, CalibrationStance::Disagrees, 'La evidencia no es concluyente.'),
    );

    $recommendation = app(RecordCalibrationRecommendationAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationRecommendationDTO(
            type: CalibrationRecommendationType::InstructionsUpdate,
            title: 'Actualizar instrucciones',
            description: 'Documentar la interpretación.',
            priority: CalibrationRecommendationPriority::Medium,
        ),
    );

    closeCalibrationAs($fixture['facilitator'], $fixture['session']->fresh());

    expect(fn () => app(UpdateCalibrationRecommendationAction::class)->execute(
        $fixture['session']->fresh(),
        $recommendation,
        new UpdateCalibrationRecommendationDTO(
            status: CalibrationRecommendationStatus::Addressed,
            priority: CalibrationRecommendationPriority::High,
        ),
    ))->toThrow(AuthorizationException::class)
        ->and(fn () => app(UpdateCalibrationAgreementAction::class)->execute(
            $fixture['session']->fresh(),
            $agreement,
            new UpdateCalibrationAgreementDTO(
                outcome: CalibrationOutcome::NoConsensus,
                interpretation: 'Cambio posterior.',
                justification: 'No permitido.',
            ),
        ))->toThrow(AuthorizationException::class);
});

it('actualiza el seguimiento desde el componente de revisión', function () {
    $fixture = calibrationClosureUnderReview();
    $this->actingAs($fixture['facilitator']);

    $recommendation = app(RecordCalibrationRecommendationAction::class)->execute(
        $fixture['session'],
        new RecordCalibrationRecommendationDTO(
            type: CalibrationRecommendationType::CriterionClarification,
            title: 'Aclarar criterio',
            description: 'Documentar la interpretación.',
            priority: CalibrationRecommendationPriority::Medium,
            status: CalibrationRecommendationStatus::InReview,
        ),
    );

    Livewire::test(CalibrationReview::class, ['session' => $fixture['session']])
        ->call('editRecommendation', $recommendation->id)
        ->assertSet('updateRecommendationId', $recommendation->id)
        ->set('updateRecommendationStatus', CalibrationRecommendationStatus::Addressed->value)
        ->set('updateRecommendationPriority', CalibrationRecommendationPriority::High->value)
        ->set('updateRecommendationFollowUpAt', '2026-12-31 10:00')
        ->set('updateRecommendationObservations', 'Atendida desde la interfaz.')
        ->call('updateRecommendation')
        ->assertHasNoErrors();

    $recommendation->refresh();

    expect($recommendation->status)->toBe(CalibrationRecommendationStatus::Addressed)
        ->and($recommendation->follow_up_at?->format('Y-m-d H:i'))->toBe('2026-12-31 10:00')
        ->and($recommendation->observations)->toBe('Atendida desde la interfaz.');
});
