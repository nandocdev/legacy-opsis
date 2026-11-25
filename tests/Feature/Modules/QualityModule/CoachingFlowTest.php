<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Coaching\CloseCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\CompleteCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\CreateCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\RecordCoachingFollowUpAction;
use App\Modules\QualityModule\Actions\Coaching\ScheduleCoachingSessionAction;
use App\Modules\QualityModule\Actions\Commitments\CreateCoachingCommitmentAction;
use App\Modules\QualityModule\Actions\Commitments\RecordCommitmentProgressAction;
use App\Modules\QualityModule\Actions\Commitments\UpdateCommitmentStatusAction;
use App\Modules\QualityModule\Actions\Improvement\ActivateImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\CompleteImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\CreateImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\RecordImprovementPlanFollowUpAction;
use App\Modules\QualityModule\Actions\Improvement\VerifyImprovementAction;
use App\Modules\QualityModule\DTOs\CreateCoachingSessionDTO;
use App\Modules\QualityModule\DTOs\CreateImprovementPlanDTO;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Enums\ImprovementVerificationResult;
use App\Modules\QualityModule\Events\CoachingCommitmentAssigned;
use App\Modules\QualityModule\Events\CoachingSessionCompleted;
use App\Modules\QualityModule\Events\CoachingSessionScheduled;
use App\Modules\QualityModule\Events\ImprovementPlanCreated;
use App\Modules\QualityModule\Exceptions\CoachingSessionExistsException;
use App\Modules\QualityModule\Models\CoachingCommitment;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Services\QualityAccessService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

function coachingFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_COACH_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $employee = Employee::factory()->create();
    $agent = User::factory()->create();
    $employee->update(['user_id' => $agent->id]);

    $supervisor = User::factory()->create();
    $supervisor->assignRole(Role::findByName('supervisor', 'web'));

    $team = Team::create(['name' => 'Coaching Team '.uniqid(), 'supervisor_id' => $supervisor->id, 'is_active' => true]);
    $employee->update(['team_id' => $team->id]);

    $evaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $supervisor->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 70,
        'score_final' => 70,
        'status' => EvaluationStatus::Completed,
    ]);

    return compact('queue', 'employee', 'agent', 'supervisor', 'team', 'evaluation');
}

function createCoachingSession(array $fixture, array $overrides = []): CoachingSession
{
    return app(CreateCoachingSessionAction::class)->execute(new CreateCoachingSessionDTO(
        evaluation_id: $fixture['evaluation']->id,
        owner_id: $fixture['supervisor']->id,
        created_by: $fixture['supervisor']->id,
        scheduled_at: array_key_exists('scheduled_at', $overrides) ? $overrides['scheduled_at'] : now()->addDay()->format('Y-m-d H:i:s'),
        follow_up_at: $overrides['follow_up_at'] ?? null,
        strengths: $overrides['strengths'] ?? 'Buena empatía',
        opportunities: $overrides['opportunities'] ?? 'Mejorar cierre',
        supervisor_notes: $overrides['supervisor_notes'] ?? 'Sesión inicial',
        agreements: $overrides['agreements'] ?? 'Practicar cierre',
    ));
}

it('crea una sesión desde una evaluación completada y sincroniza feedback', function () {
    $fixture = coachingFixture();

    $session = createCoachingSession($fixture);

    expect($session->status)->toBe(CoachingStatus::Scheduled)
        ->and($session->employee_id)->toBe($fixture['employee']->id)
        ->and($fixture['evaluation']->fresh()->feedback_status)->toBe(FeedbackStatus::Scheduled);
});

it('impide dos sesiones activas para la misma evaluación', function () {
    $fixture = coachingFixture();

    createCoachingSession($fixture);
    createCoachingSession($fixture);
})->throws(CoachingSessionExistsException::class);

it('programa completa y cierra una sesión con compromisos cumplidos', function () {
    $fixture = coachingFixture();

    $session = createCoachingSession($fixture, ['scheduled_at' => null]);

    expect($session->status)->toBe(CoachingStatus::Pending);

    app(ScheduleCoachingSessionAction::class)->execute($session, now()->addDay()->format('Y-m-d H:i:s'));

    $completed = app(CompleteCoachingSessionAction::class)->execute($session, [
        'agreements' => 'Acuerdo actualizado',
        'follow_up_at' => now()->addWeek()->format('Y-m-d H:i:s'),
    ]);

    expect($completed->status)->toBe(CoachingStatus::FollowUpPending)
        ->and($fixture['evaluation']->fresh()->feedback_status)->toBe(FeedbackStatus::Delivered);

    $commitment = app(CreateCoachingCommitmentAction::class)->execute(
        $completed,
        $fixture['supervisor']->id,
        $fixture['supervisor']->id,
        'Registrar cierre correcto',
        now()->addDays(3)->toDateString(),
    );

    app(UpdateCommitmentStatusAction::class)->execute(
        $commitment,
        CommitmentStatus::Completed,
        $fixture['supervisor']->id,
        'Cumplido',
        'Evidencia de cierre',
    );

    $closed = app(CloseCoachingSessionAction::class)->execute($completed);

    expect($closed->status)->toBe(CoachingStatus::Closed)
        ->and($fixture['evaluation']->fresh()->feedback_status)->toBe(FeedbackStatus::Closed);
});

it('detecta compromisos vencidos y exige evidencia para completarlos', function () {
    $fixture = coachingFixture();
    $session = createCoachingSession($fixture);

    $commitment = app(CreateCoachingCommitmentAction::class)->execute(
        $session,
        $fixture['supervisor']->id,
        $fixture['supervisor']->id,
        'Compromiso vencido',
        now()->subDay()->toDateString(),
    );

    expect($commitment->isOverdue())->toBeTrue()
        ->and(CoachingCommitment::overdue()->count())->toBe(1);

    app(UpdateCommitmentStatusAction::class)->execute(
        $commitment,
        CommitmentStatus::Completed,
        $fixture['supervisor']->id,
    );
})->throws(InvalidArgumentException::class);

it('registra avances históricos de compromisos sin borrar anteriores', function () {
    $fixture = coachingFixture();
    $session = createCoachingSession($fixture);

    $commitment = app(CreateCoachingCommitmentAction::class)->execute(
        $session,
        $fixture['supervisor']->id,
        $fixture['supervisor']->id,
        'Compromiso con avances',
        now()->addDays(5)->toDateString(),
    );

    $action = app(RecordCommitmentProgressAction::class);
    $action->execute($commitment, $fixture['supervisor']->id, 'Primer avance');
    $action->execute($commitment, $fixture['supervisor']->id, 'Segundo avance');

    expect($commitment->progressEntries()->count())->toBe(2);
});

it('registra seguimientos de sesión de forma histórica', function () {
    $fixture = coachingFixture();
    $session = createCoachingSession($fixture);
    app(CompleteCoachingSessionAction::class)->execute($session);

    $action = app(RecordCoachingFollowUpAction::class);
    $action->execute($session, $fixture['supervisor']->id, ['progress' => 'Avance 1']);
    $action->execute($session, $fixture['supervisor']->id, ['progress' => 'Avance 2']);

    expect($session->followUps()->count())->toBe(2);
});

it('crea un plan de mejora con evaluaciones sesiones acciones y verificación', function () {
    $fixture = coachingFixture();
    $session = createCoachingSession($fixture);

    $plan = app(CreateImprovementPlanAction::class)->execute(new CreateImprovementPlanDTO(
        employee_id: $fixture['employee']->id,
        owner_id: $fixture['supervisor']->id,
        created_by: $fixture['supervisor']->id,
        title: 'Plan de cierre',
        problem: 'Cierres incompletos',
        objective: 'Mejorar cierre al 90%',
        indicator: 'Score de cierre',
        initial_value: '60',
        target_value: '90',
        start_date: now()->toDateString(),
        due_date: now()->addMonth()->toDateString(),
        evaluationIds: [$fixture['evaluation']->id],
        coachingSessionIds: [$session->id],
        actions: [
            ['description' => 'Practicar guion', 'owner_id' => $fixture['supervisor']->id, 'due_date' => now()->addWeek()->toDateString()],
        ],
    ));

    expect($plan->status)->toBe(ImprovementPlanStatus::Draft)
        ->and($plan->evaluations)->toHaveCount(1)
        ->and($plan->sessions)->toHaveCount(1)
        ->and($plan->actions)->toHaveCount(1);

    app(ActivateImprovementPlanAction::class)->execute($plan);
    expect($plan->fresh()->status)->toBe(ImprovementPlanStatus::Active);

    app(RecordImprovementPlanFollowUpAction::class)->execute($plan, $fixture['supervisor']->id, [
        'progress' => 'Avance del plan',
        'evidence' => 'Evidencia',
    ]);

    app(VerifyImprovementAction::class)->execute(
        $plan,
        $fixture['supervisor']->id,
        ImprovementVerificationResult::Improved,
        $fixture['evaluation']->id,
        'Evaluación posterior',
        'Mejora sostenida',
    );

    $completed = app(CompleteImprovementPlanAction::class)->execute($plan, 'Objetivo alcanzado');

    expect($completed->status)->toBe(ImprovementPlanStatus::Completed)
        ->and($completed->followUps)->toHaveCount(1)
        ->and($completed->verifications)->toHaveCount(1);
});

it('aplica alcance de supervisor agente y terceros', function () {
    $fixture = coachingFixture();
    $session = createCoachingSession($fixture);
    $access = app(QualityAccessService::class);

    expect($access->canAccessEmployee($fixture['supervisor'], $fixture['employee']))->toBeTrue()
        ->and($access->canAccessEmployee($fixture['agent'], $fixture['employee']))->toBeTrue()
        ->and($access->canAccessEmployee(User::factory()->create(), $fixture['employee']))->toBeFalse();

    expect(Gate::forUser($fixture['supervisor'])->allows('view', $session))->toBeTrue()
        ->and(Gate::forUser($fixture['agent'])->allows('view', $session))->toBeTrue()
        ->and(Gate::forUser(User::factory()->create())->allows('view', $session))->toBeFalse();
});

it('despacha eventos de dominio en las transiciones principales', function () {
    Event::fake();

    $fixture = coachingFixture();
    $session = app(CreateCoachingSessionAction::class)->execute(new CreateCoachingSessionDTO(
        evaluation_id: $fixture['evaluation']->id,
        owner_id: $fixture['supervisor']->id,
        created_by: $fixture['supervisor']->id,
        scheduled_at: now()->addDay()->format('Y-m-d H:i:s'),
    ));

    app(ScheduleCoachingSessionAction::class)->execute($session, now()->addDays(2)->format('Y-m-d H:i:s'));
    Event::assertDispatched(CoachingSessionScheduled::class);

    app(CompleteCoachingSessionAction::class)->execute($session);
    Event::assertDispatched(CoachingSessionCompleted::class);

    app(CreateCoachingCommitmentAction::class)->execute(
        $session,
        $fixture['supervisor']->id,
        $fixture['supervisor']->id,
        'Compromiso con evento',
        now()->addDays(3)->toDateString(),
    );
    Event::assertDispatched(CoachingCommitmentAssigned::class);

    app(CreateImprovementPlanAction::class)->execute(new CreateImprovementPlanDTO(
        employee_id: $fixture['employee']->id,
        owner_id: $fixture['supervisor']->id,
        created_by: $fixture['supervisor']->id,
        title: 'Plan con evento',
        problem: 'Problema',
        objective: 'Objetivo',
        indicator: 'Indicador',
        start_date: now()->toDateString(),
        due_date: now()->addMonth()->toDateString(),
        evaluationIds: [$fixture['evaluation']->id],
        coachingSessionIds: [$session->id],
        actions: [['description' => 'Acción', 'owner_id' => $fixture['supervisor']->id]],
    ));
    Event::assertDispatched(ImprovementPlanCreated::class);
});
