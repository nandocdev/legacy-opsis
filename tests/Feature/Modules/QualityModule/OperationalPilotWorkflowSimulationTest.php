<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Coaching\CloseCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\CompleteCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\CreateCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\RecordCoachingFollowUpAction;
use App\Modules\QualityModule\Actions\Commitments\CreateCoachingCommitmentAction;
use App\Modules\QualityModule\Actions\Commitments\RecordCommitmentProgressAction;
use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use App\Modules\QualityModule\Actions\Evaluations\AssignEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\FinalizeEvaluationAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Improvement\ActivateImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\CompleteImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\CreateImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\RecordImprovementPlanFollowUpAction;
use App\Modules\QualityModule\Actions\Improvement\VerifyImprovementAction;
use App\Modules\QualityModule\Actions\Intelligence\DetectRecurringFindingsAction;
use App\Modules\QualityModule\Actions\Queue\ConfigureQueueQualityAction;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Actions\Sampling\UpsertSamplingTargetAction;
use App\Modules\QualityModule\DTOs\CreateCoachingSessionDTO;
use App\Modules\QualityModule\DTOs\CreateImprovementPlanDTO;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Enums\ImprovementVerificationResult;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Livewire\EvaluationStation;
use App\Modules\QualityModule\Livewire\QualityDashboard;
use App\Modules\QualityModule\Livewire\QualityIntelligence;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormRedFlag;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use Livewire\Livewire;

it('valida el ciclo operacional completo del piloto desde configuracion hasta intelligence y auditoria', function () {
    $queue = CallQueue::create([
        'name' => 'CSQ_PILOT_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $team = Team::create(['name' => 'Team Pilot']);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $supervisor = User::factory()->create();
    $supervisor->assignRole(Role::findByName('quality-supervisor', 'web'));
    $supervisor->givePermissionTo(Permission::findOrCreate('quality.dashboard.view', 'web'));
    $team->update(['supervisor_id' => $supervisor->id]);

    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    $agentUser = User::factory()->create();
    $agent = Employee::factory()->create(['team_id' => $team->id, 'user_id' => $agentUser->id]);

    // 1. Configuración de formulario, cola y meta de muestreo
    $form = Form::create(['code' => 'QA-PILOT-'.uniqid(), 'name' => 'Pilot Form', 'is_active' => true]);
    $draft = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'draft', 'source' => 'pilot']);
    $section = FormSection::create(['form_version_id' => $draft->id, 'name' => 'Protocolo', 'orden' => 1]);
    $criteria = Criteria::create(['code' => 'PILOT-C1-'.uniqid()]);
    $cv = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Validación de identidad',
        'puntaje' => 20,
        'valid_from' => now()->toDateString(),
    ]);
    FormCriterion::create(['form_section_id' => $section->id, 'criteria_version_id' => $cv->id, 'orden' => 1, 'weight' => 20]);
    FormClassification::create(['form_version_id' => $draft->id, 'label' => 'Cumple', 'min_score' => 80, 'max_score' => 100, 'color' => 'green']);
    FormClassification::create(['form_version_id' => $draft->id, 'label' => 'Crítico', 'min_score' => 0, 'max_score' => 79, 'color' => 'red']);
    $redFlag = RedFlagCriteria::create(['criterio_text' => 'Omisión de seguridad', 'perdida' => 25, 'impact_type' => FindingImpact::Penalty, 'impact_value' => 25, 'is_active' => true]);
    FormRedFlag::create(['form_version_id' => $draft->id, 'red_flag_criteria_id' => $redFlag->id]);

    $published = app(PublishFormVersionAction::class)->execute($draft);
    app(ConfigureQueueQualityAction::class)->execute($queue->id, $published->id, true, SamplingStrategy::Manual);
    app(UpsertSamplingTargetAction::class)->execute(
        $queue->id,
        'monthly',
        now()->startOfMonth()->toDateString(),
        now()->endOfMonth()->toDateString(),
        null,
        5,
        SamplingStrategy::Manual,
    );

    // 2. Asignación formal, inicio en estación y finalización con hallazgo
    $call = CallRecord::create([
        'cisco_call_id' => 'pilot-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-7788',
        'ivr_started_at' => now()->subMinutes(15),
        'ivr_ended_at' => now()->subMinutes(10),
        'employee_id' => $agent->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(10),
    ]);

    $assigned = app(AssignEvaluationAction::class)->execute($call->id, $evaluator->id, $admin->id, SamplingStrategy::Manual);
    expect($assigned->status)->toBe(EvaluationStatus::Pending);

    Livewire::actingAs($evaluator)
        ->test(EvaluationStation::class, ['evaluation' => $assigned])
        ->assertOk();

    $finalized = app(FinalizeEvaluationAction::class)->execute(
        $assigned->fresh(),
        [$cv->id => ['respuesta' => 'no_cumple', 'comentario' => 'No validó datos']],
        [$redFlag->id],
        'Requiere coaching inmediato',
        $evaluator->id,
    );

    expect($finalized->status)->toBe(EvaluationStatus::Completed)
        ->and($finalized->score_final)->toBe(0)
        ->and($finalized->has_redflag)->toBeTrue();

    // 3. Coaching, compromiso, follow-up, cierre y Plan de Mejora con verificación
    $this->actingAs($supervisor);
    $coaching = app(CreateCoachingSessionAction::class)->execute(new CreateCoachingSessionDTO(
        evaluation_id: $finalized->id,
        owner_id: $supervisor->id,
        created_by: $supervisor->id,
        opportunities: 'Validación de identidad',
    ));
    $commitment = app(CreateCoachingCommitmentAction::class)->execute(
        $coaching,
        $supervisor->id,
        $supervisor->id,
        'Aplicar checklist de validación',
        now()->addDays(5)->toDateString(),
    );
    app(CompleteCoachingSessionAction::class)->execute($coaching);
    app(RecordCoachingFollowUpAction::class)->execute($coaching->fresh(), $supervisor->id, ['progress' => 'Práctica realizada']);
    app(RecordCommitmentProgressAction::class)->execute($commitment->fresh(), $supervisor->id, 'Verificado en 2 llamadas', 'Evidencia OK', CommitmentStatus::Completed);
    $closedCoaching = app(CloseCoachingSessionAction::class)->execute($coaching->fresh());
    expect($closedCoaching->status)->toBe(CoachingStatus::Closed);

    $plan = app(CreateImprovementPlanAction::class)->execute(new CreateImprovementPlanDTO(
        employee_id: $agent->id,
        owner_id: $supervisor->id,
        created_by: $supervisor->id,
        title: 'Plan Seguridad Piloto',
        problem: 'Omisión de validación',
        objective: '100% cumplimiento en validación',
        indicator: 'Criterio Validación',
        initial_value: '0%',
        target_value: '100%',
        start_date: now()->toDateString(),
        due_date: now()->addDays(14)->toDateString(),
        evaluationIds: [$finalized->id],
        coachingSessionIds: [$closedCoaching->id],
    ));
    $activePlan = app(ActivateImprovementPlanAction::class)->execute($plan);
    app(RecordImprovementPlanFollowUpAction::class)->execute($activePlan, $supervisor->id, ['progress' => 'Seguimiento semanal']);
    app(VerifyImprovementAction::class)->execute($activePlan, $supervisor->id, ImprovementVerificationResult::Improved, $finalized->id, 'Evidencia verificada');
    $completedPlan = app(CompleteImprovementPlanAction::class)->execute($activePlan->fresh(), 'Plan completado');
    expect($completedPlan->status)->toBe(ImprovementPlanStatus::Completed);

    // 4. Dashboard, Sampling, Quality Intelligence y Auditoría Read-Only
    $compliance = app(CalculateSamplingComplianceAction::class)->execute($queue->id, now()->startOfMonth(), now()->endOfMonth(), $supervisor->id);
    expect($compliance['completed'])->toBe(1)
        ->and($compliance['target'])->toBe(5)
        ->and($compliance['pending_to_start'])->toBe(4);

    $dashboard = app(BuildQualityDashboardAction::class)->execute(['queue_id' => $queue->id], $supervisor);
    expect($dashboard['completed'])->toBe(1)
        ->and($dashboard['with_red_flags'])->toBe(1);

    $ctx = AnalyticalContextDTO::fromFilters(['queue_id' => $queue->id, 'min_sample_size' => 1], $supervisor->id);
    $recurring = app(DetectRecurringFindingsAction::class)->execute($ctx, $supervisor);
    expect($recurring['by_criterion'])->toHaveCount(1);

    Livewire::actingAs($supervisor)->test(QualityDashboard::class)->assertOk();
    Livewire::actingAs($supervisor)->test(QualityIntelligence::class)->assertOk();
    Livewire::actingAs($auditor)->test(QualityDashboard::class)->assertOk();
    Livewire::actingAs($auditor)->test(QualityIntelligence::class)->assertOk();

    // Auditor permanece estrictamente read-only
    expect($auditor->can('view', $finalized))->toBeTrue()
        ->and($auditor->can('assign', $finalized))->toBeFalse()
        ->and($auditor->can('update', $closedCoaching))->toBeFalse()
        ->and($auditor->can('update', $completedPlan))->toBeFalse();
});
