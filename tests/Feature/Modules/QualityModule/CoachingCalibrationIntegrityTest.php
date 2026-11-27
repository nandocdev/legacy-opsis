<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Coaching\CloseCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\CompleteCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\CreateCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\RecordCoachingFollowUpAction;
use App\Modules\QualityModule\Actions\Coaching\UpdateCoachingSessionAction;
use App\Modules\QualityModule\Actions\Commitments\CreateCoachingCommitmentAction;
use App\Modules\QualityModule\Actions\Commitments\RecordCommitmentProgressAction;
use App\Modules\QualityModule\Actions\Improvement\ActivateImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\CompleteImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\CreateImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\RecordImprovementPlanFollowUpAction;
use App\Modules\QualityModule\Actions\Improvement\UpdateImprovementActionStatusAction;
use App\Modules\QualityModule\Actions\Improvement\UpdateImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\VerifyImprovementAction;
use App\Modules\QualityModule\DTOs\CreateCoachingSessionDTO;
use App\Modules\QualityModule\DTOs\CreateImprovementPlanDTO;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Enums\ImprovementVerificationResult;
use App\Modules\QualityModule\Models\CalibrationResult;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormVersion;

function f45Fixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_F45_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $teamA = Team::create(['name' => 'Team F45 A']);
    $teamB = Team::create(['name' => 'Team F45 B']);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $coordinator = User::factory()->create();
    $coordinator->assignRole(Role::findByName('quality-coordinator', 'web'));

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));
    $teamA->update(['supervisor_id' => $supervisorA->id]);

    $supervisorB = User::factory()->create();
    $supervisorB->assignRole(Role::findByName('quality-supervisor', 'web'));
    $teamB->update(['supervisor_id' => $supervisorB->id]);

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    $employeeA = Employee::factory()->create(['team_id' => $teamA->id]);
    $employeeB = Employee::factory()->create(['team_id' => $teamB->id]);

    $completedEval = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employeeA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 75,
        'score_base' => 75,
        'score_final' => 75,
        'status' => EvaluationStatus::Completed,
    ]);

    return compact('queue', 'admin', 'coordinator', 'supervisorA', 'supervisorB', 'auditor', 'employeeA', 'employeeB', 'completedEval');
}

it('protege el ciclo de vida de coaching y bloquea ediciones tras cierre', function () {
    ['admin' => $admin, 'coordinator' => $coordinator, 'completedEval' => $completedEval] = f45Fixture();

    $session = app(CreateCoachingSessionAction::class)->execute(new CreateCoachingSessionDTO(
        evaluation_id: $completedEval->id,
        owner_id: $admin->id,
        created_by: $admin->id,
        strengths: 'Buen saludo',
        opportunities: 'Cierre',
    ));

    $commitment = app(CreateCoachingCommitmentAction::class)->execute(
        $session,
        $admin->id,
        $admin->id,
        'Mejorar cierre de llamada',
        now()->addDays(5)->toDateString(),
    );

    app(CompleteCoachingSessionAction::class)->execute($session);
    app(RecordCommitmentProgressAction::class)->execute(
        $commitment,
        $admin->id,
        'Cumplido',
        'Llamada auditada #123',
        CommitmentStatus::Completed,
    );

    $closed = app(CloseCoachingSessionAction::class)->execute($session->fresh());

    expect($closed->status)->toBe(CoachingStatus::Closed)
        ->and($coordinator->can('update', $closed))->toBeFalse()
        ->and($coordinator->can('followUp', $closed))->toBeFalse()
        ->and($coordinator->can('createCommitment', $closed))->toBeFalse();

    expect(fn () => app(UpdateCoachingSessionAction::class)->execute($closed, ['strengths' => 'Editado']))
        ->toThrow(DomainException::class)
        ->and(fn () => app(RecordCoachingFollowUpAction::class)->execute($closed, $admin->id, ['progress' => 'Extra']))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => app(RecordCommitmentProgressAction::class)->execute($commitment->fresh(), $admin->id, 'Extra'))
        ->toThrow(InvalidArgumentException::class);
});

it('diferencia follow-up de verification y valida estado e integridad del plan de mejora', function () {
    ['queue' => $queue, 'admin' => $admin, 'coordinator' => $coordinator, 'employeeA' => $employeeA, 'completedEval' => $completedEval] = f45Fixture();

    $plan = app(CreateImprovementPlanAction::class)->execute(new CreateImprovementPlanDTO(
        employee_id: $employeeA->id,
        owner_id: $admin->id,
        created_by: $admin->id,
        title: 'Plan de cierre',
        problem: 'Cierre incompleto',
        objective: 'Elevar score a 90%',
        indicator: 'Score QA',
        initial_value: '75',
        target_value: '90',
        start_date: now()->toDateString(),
        due_date: now()->addDays(15)->toDateString(),
        evaluationIds: [$completedEval->id],
        actions: [[
            'description' => 'Práctica guiada',
            'owner_id' => $admin->id,
            'due_date' => now()->addDays(7)->toDateString(),
        ]],
    ));

    // Plan en Draft no puede verificarse ni recibir follow-up
    expect($coordinator->can('verify', $plan))->toBeFalse()
        ->and(fn () => app(VerifyImprovementAction::class)->execute($plan, $admin->id, ImprovementVerificationResult::Improved))
        ->toThrow(InvalidArgumentException::class);

    $active = app(ActivateImprovementPlanAction::class)->execute($plan);

    // Follow-up NO cambia estado del plan ni crea verificación
    $afterFollowUp = app(RecordImprovementPlanFollowUpAction::class)->execute($active, $admin->id, [
        'progress' => 'Avance 50%',
        'evidence' => 'Sesión registrada',
    ]);
    expect($afterFollowUp->status)->toBe(ImprovementPlanStatus::Active)
        ->and($afterFollowUp->verifications()->count())->toBe(0);

    // Validación de fecha compromiso < inicio
    expect(fn () => app(UpdateImprovementPlanAction::class)->execute($active, [
        'due_date' => now()->subDays(5)->toDateString(),
    ]))->toThrow(InvalidArgumentException::class);

    // Verificación rechaza evaluaciones en progreso
    $inProgressEval = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employeeA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'status' => EvaluationStatus::InProgress,
    ]);

    expect(fn () => app(VerifyImprovementAction::class)->execute(
        $active,
        $admin->id,
        ImprovementVerificationResult::Improved,
        $inProgressEval->id,
    ))->toThrow(InvalidArgumentException::class);

    // Verificación válida con evaluación completada y cierre del plan
    $verified = app(VerifyImprovementAction::class)->execute(
        $active,
        $admin->id,
        ImprovementVerificationResult::Improved,
        $completedEval->id,
        'Score validado',
    );
    expect($verified->verifications()->count())->toBe(1);

    $completedPlan = app(CompleteImprovementPlanAction::class)->execute($verified, 'Objetivo logrado.');
    expect($completedPlan->status)->toBe(ImprovementPlanStatus::Completed)
        ->and($coordinator->can('verify', $completedPlan))->toBeFalse();

    $planAction = $completedPlan->actions()->first();
    expect(fn () => app(UpdateImprovementActionStatusAction::class)->execute($planAction, CommitmentStatus::Completed, $admin->id, 'Tardío'))
        ->toThrow(InvalidArgumentException::class);
});

it('protege inmutabilidad del resultado de calibracion congelado y scope de coaching/improvement', function () {
    ['queue' => $queue, 'admin' => $admin, 'supervisorA' => $supervisorA, 'supervisorB' => $supervisorB, 'auditor' => $auditor, 'employeeA' => $employeeA, 'completedEval' => $completedEval] = f45Fixture();

    $form = Form::create(['code' => 'CAL-IMM-'.uniqid(), 'name' => 'Cal Imm', 'is_active' => true]);
    $formVersion = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now(), 'source' => 'test']);

    $call = CallRecord::create([
        'cisco_call_id' => 'f45-cal-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0199',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employeeA->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    $calSession = CalibrationSession::create([
        'code' => 'CAL-'.uniqid(),
        'title' => 'Calibración Inmutable',
        'queue_id' => $queue->id,
        'call_record_id' => $call->id,
        'source_evaluation_id' => $completedEval->id,
        'form_version_id' => $formVersion->id,
        'employee_id' => $employeeA->id,
        'facilitator_id' => $admin->id,
        'created_by' => $admin->id,
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    $frozen = CalibrationResult::create([
        'calibration_session_id' => $calSession->id,
        'consensus_score' => 85,
        'consensus_justification' => 'Consenso oficial',
        'summary' => 'Resumen oficial de calibración',
        'snapshot' => ['immutable' => true],
        'generated_by' => $admin->id,
        'generated_at' => now(),
        'frozen_at' => now(),
    ]);

    // Resultado congelado es inmutable
    expect(fn () => $frozen->update(['consensus_score' => 50]))->toThrow(LogicException::class)
        ->and(fn () => $frozen->delete())->toThrow(LogicException::class)
        ->and($completedEval->fresh()->score_final)->toBe(75);

    // Scope e IDOR en Coaching e Improvement
    $coaching = app(CreateCoachingSessionAction::class)->execute(new CreateCoachingSessionDTO(
        evaluation_id: $completedEval->id,
        owner_id: $supervisorA->id,
        created_by: $supervisorA->id,
    ));

    expect($supervisorA->can('view', $coaching))->toBeTrue()
        ->and($supervisorB->can('view', $coaching))->toBeFalse()
        ->and($supervisorB->can('update', $coaching))->toBeFalse()
        ->and($auditor->can('view', $coaching))->toBeTrue()
        ->and($auditor->can('update', $coaching))->toBeFalse();
});
