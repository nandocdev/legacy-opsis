<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Intelligence\AnalyzeCoachingEffectivenessAction;
use App\Modules\QualityModule\Actions\Intelligence\DetectQualityRiskSignalsAction;
use App\Modules\QualityModule\Actions\Intelligence\IdentifyImprovementOpportunitiesAction;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Livewire\QualityIntelligence;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationRedFlag;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\ImprovementPlan;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use Livewire\Livewire;

function iqE2eFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_IQE2E_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $teamA = Team::create(['name' => 'Team IQE2E A']);
    $teamB = Team::create(['name' => 'Team IQE2E B']);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));
    $supervisorA->givePermissionTo(Permission::findOrCreate('quality.dashboard.view', 'web'));
    $teamA->update(['supervisor_id' => $supervisorA->id]);

    $unauthorizedUser = User::factory()->create();

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $empA = Employee::factory()->create(['team_id' => $teamA->id]);
    $empB = Employee::factory()->create(['team_id' => $teamB->id]);

    $form = Form::create(['code' => 'QA-IQE2E-'.uniqid(), 'name' => 'IQ E2E Form', 'is_active' => true]);
    $v1 = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now(), 'source' => 'test']);

    $criteria = Criteria::create(['code' => 'IQE2E-CRIT-'.uniqid()]);
    $cv1 = CriteriaVersion::create(['criteria_id' => $criteria->id, 'version' => 1, 'criterio_text' => 'Verificación obligatoria', 'puntaje' => 10, 'valid_from' => now()->toDateString()]);

    $redFlag = RedFlagCriteria::create([
        'criterio_text' => 'Falta crítica E2E',
        'perdida' => 25,
        'impact_type' => FindingImpact::Penalty,
        'impact_value' => 25,
        'is_active' => true,
    ]);

    return compact('queue', 'teamA', 'teamB', 'supervisorA', 'unauthorizedUser', 'admin', 'empA', 'empB', 'v1', 'cv1', 'redFlag');
}

it('detecta senales deterministicas y oportunidades sin crear planes automaticos ni filtrar scope', function () {
    ['queue' => $queue, 'supervisorA' => $supervisorA, 'admin' => $admin, 'empA' => $empA, 'empB' => $empB, 'v1' => $v1, 'cv1' => $cv1, 'redFlag' => $redFlag] = iqE2eFixture();

    // Baseline Team A: 3 evaluaciones a 90
    foreach (range(1, 3) as $i) {
        Evaluation::create([
            'queue_id' => $queue->id,
            'form_version_id' => $v1->id,
            'employee_id' => $empA->id,
            'evaluator_id' => $admin->id,
            'evaluation_purpose' => EvaluationPurpose::Operational,
            'dteval' => now()->subDays(12)->toDateString(),
            'score_final' => 90,
            'status' => EvaluationStatus::Completed,
        ]);
    }

    // Current Team A: 3 evaluaciones a 60 con falla en criterio y 2 red flags
    foreach (range(1, 3) as $i) {
        $eval = Evaluation::create([
            'queue_id' => $queue->id,
            'form_version_id' => $v1->id,
            'employee_id' => $empA->id,
            'evaluator_id' => $admin->id,
            'evaluation_purpose' => EvaluationPurpose::Operational,
            'dteval' => now()->toDateString(),
            'score_final' => 60,
            'has_redflag' => $i <= 2,
            'status' => EvaluationStatus::Completed,
        ]);

        EvaluationScore::create([
            'evaluation_id' => $eval->id,
            'criteria_version_id' => $cv1->id,
            'criterio_text' => 'Verificación obligatoria',
            'respuesta' => 'no_cumple',
            'peso' => 10,
            'es_aplicable' => true,
            'puntaje_obtenido' => 0,
        ]);

        if ($i <= 2) {
            EvaluationRedFlag::create([
                'evaluation_id' => $eval->id,
                'red_flag_criteria_id' => $redFlag->id,
                'impact_type' => FindingImpact::Penalty,
                'impact_value' => 25,
                'penalty_applied' => 25,
            ]);
        }
    }

    // Team B con señal fuera de scope para supervisorA
    foreach (range(1, 3) as $i) {
        $evalB = Evaluation::create([
            'queue_id' => $queue->id,
            'form_version_id' => $v1->id,
            'employee_id' => $empB->id,
            'evaluator_id' => $admin->id,
            'evaluation_purpose' => EvaluationPurpose::Operational,
            'dteval' => now()->toDateString(),
            'score_final' => 50,
            'has_redflag' => true,
            'status' => EvaluationStatus::Completed,
        ]);
        EvaluationRedFlag::create([
            'evaluation_id' => $evalB->id,
            'red_flag_criteria_id' => $redFlag->id,
            'impact_type' => FindingImpact::Penalty,
            'impact_value' => 25,
            'penalty_applied' => 25,
        ]);
    }

    $context = new AnalyticalContextDTO(
        periodStart: now()->subDays(2)->toDateString(),
        periodEnd: now()->toDateString(),
        baselineStart: now()->subDays(14)->toDateString(),
        baselineEnd: now()->subDays(10)->toDateString(),
        minSampleSize: 3,
        queueId: $queue->id,
    );

    $signals = app(DetectQualityRiskSignalsAction::class)->execute($context, $supervisorA);
    $signalTypes = $signals->pluck('signalType')->all();

    expect($signalTypes)->toContain(
        'score_deterioration',
        'criterion_non_compliance_spike',
        'recurrent_red_flag',
        'agent_finding_recurrence',
    );

    // Con minSampleSize = 10 no debe emitir falsos positivos
    $highMinContext = new AnalyticalContextDTO(
        periodStart: $context->periodStart,
        periodEnd: $context->periodEnd,
        baselineStart: $context->baselineStart,
        baselineEnd: $context->baselineEnd,
        minSampleSize: 10,
        queueId: $queue->id,
    );
    expect(app(DetectQualityRiskSignalsAction::class)->execute($highMinContext, $supervisorA))->toBeEmpty();

    // Oportunidades generadas sin crear planes automáticamente
    $plansBefore = ImprovementPlan::count();
    $opportunities = app(IdentifyImprovementOpportunitiesAction::class)->execute($context, $supervisorA);

    expect($opportunities)->not->toBeEmpty()
        ->and(ImprovementPlan::count())->toBe($plansBefore);
});

it('analiza evolucion pre y post coaching excluyendo sesiones canceladas y respetando scope', function () {
    ['queue' => $queue, 'supervisorA' => $supervisorA, 'admin' => $admin, 'empA' => $empA, 'empB' => $empB] = iqE2eFixture();

    $sourceEval = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->subDays(10)->toDateString(),
        'score_final' => 65,
        'status' => EvaluationStatus::Completed,
    ]);

    // 2 evaluaciones pre y 2 evaluaciones post
    foreach ([70, 72] as $preScore) {
        Evaluation::create([
            'queue_id' => $queue->id,
            'employee_id' => $empA->id,
            'evaluator_id' => $admin->id,
            'evaluation_purpose' => EvaluationPurpose::Operational,
            'dteval' => now()->subDays(12)->toDateString(),
            'score_final' => $preScore,
            'status' => EvaluationStatus::Completed,
        ]);
    }
    foreach ([88, 92] as $postScore) {
        Evaluation::create([
            'queue_id' => $queue->id,
            'employee_id' => $empA->id,
            'evaluator_id' => $admin->id,
            'evaluation_purpose' => EvaluationPurpose::Operational,
            'dteval' => now()->subDays(2)->toDateString(),
            'score_final' => $postScore,
            'status' => EvaluationStatus::Completed,
        ]);
    }

    $validSession = CoachingSession::create([
        'evaluation_id' => $sourceEval->id,
        'employee_id' => $empA->id,
        'owner_id' => $supervisorA->id,
        'created_by' => $supervisorA->id,
        'status' => CoachingStatus::Completed,
        'completed_at' => now()->subDays(8),
    ]);

    // Sesión cancelada NO debe incluirse
    $evalB = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empB->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->subDays(10)->toDateString(),
        'score_final' => 60,
        'status' => EvaluationStatus::Completed,
    ]);
    CoachingSession::create([
        'evaluation_id' => $evalB->id,
        'employee_id' => $empB->id,
        'owner_id' => $admin->id,
        'created_by' => $admin->id,
        'status' => CoachingStatus::Cancelled,
    ]);

    $context = AnalyticalContextDTO::fromFilters([
        'date_from' => now()->subDays(5)->toDateString(),
        'date_to' => now()->toDateString(),
        'baseline_from' => now()->subDays(20)->toDateString(),
        'baseline_to' => now()->subDays(6)->toDateString(),
    ]);

    $effectiveness = app(AnalyzeCoachingEffectivenessAction::class)->execute($context, $supervisorA);

    expect($effectiveness)->toHaveCount(1)
        ->and($effectiveness->first()->sessionId)->toBe($validSession->id)
        ->and($effectiveness->first()->hasSufficientSample)->toBeTrue()
        ->and($effectiveness->first()->preAverage)->toBe(71.0)
        ->and($effectiveness->first()->postAverage)->toBe(90.0)
        ->and($effectiveness->first()->delta)->toBe(19.0)
        ->and($effectiveness->first()->observedOutcome)->toBe('favorable_change');
});

it('renderiza QualityIntelligence con autorizacion y bloquea usuarios sin permiso', function () {
    ['supervisorA' => $supervisorA, 'unauthorizedUser' => $unauthorizedUser] = iqE2eFixture();

    $this->actingAs($unauthorizedUser)
        ->get(route('quality.intelligence'))
        ->assertForbidden();

    $this->actingAs($supervisorA)
        ->get(route('quality.intelligence'))
        ->assertOk();

    Livewire::actingAs($supervisorA)
        ->test(QualityIntelligence::class)
        ->assertOk()
        ->assertSee('Inteligencia de Calidad')
        ->assertSee('Señales de riesgo determinísticas');
});
