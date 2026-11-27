<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Calibrations\CreateCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Coaching\CreateCoachingSessionAction;
use App\Modules\QualityModule\Actions\Improvement\CreateImprovementPlanAction;
use App\Modules\QualityModule\Actions\StoreCalibrationAction;
use App\Modules\QualityModule\Actions\StoreFeedbackAction;
use App\Modules\QualityModule\DTOs\CreateCalibrationDTO;
use App\Modules\QualityModule\DTOs\CreateCalibrationSessionDTO;
use App\Modules\QualityModule\DTOs\CreateCoachingSessionDTO;
use App\Modules\QualityModule\DTOs\CreateFeedbackDTO;
use App\Modules\QualityModule\DTOs\CreateImprovementPlanDTO;
use App\Modules\QualityModule\Livewire\EvaluationResult;
use App\Modules\QualityModule\Models\Evaluation;
use App\Shared\Contracts\Quality\EvaluationRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

function createHardeningEvaluation(
    CallQueue $queue,
    Employee $employee,
    User $evaluator,
    string $status = 'completed',
): Evaluation {
    return Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $evaluator->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 80,
        'score_final' => 80,
        'status' => $status,
        'review_status' => 'none',
        'feedback_status' => 'none',
        'calibration_status' => 'none',
    ]);
}

function qualityHardeningFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_HARDENING_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));

    $teamA = Team::create([
        'name' => 'Hardening A '.uniqid(),
        'supervisor_id' => $supervisorA->id,
        'is_active' => true,
    ]);

    $supervisorB = User::factory()->create();
    $supervisorB->assignRole(Role::findByName('quality-supervisor', 'web'));

    $teamB = Team::create([
        'name' => 'Hardening B '.uniqid(),
        'supervisor_id' => $supervisorB->id,
        'is_active' => true,
    ]);

    $agentUserA = User::factory()->create();
    $employeeA = Employee::factory()->create([
        'user_id' => $agentUserA->id,
        'team_id' => $teamA->id,
    ]);

    $agentUserB = User::factory()->create();
    $employeeB = Employee::factory()->create([
        'user_id' => $agentUserB->id,
        'team_id' => $teamB->id,
    ]);

    $evaluationA = createHardeningEvaluation($queue, $employeeA, $supervisorA);
    $evaluationAInProgress = createHardeningEvaluation($queue, $employeeA, $supervisorA, 'in_progress');
    $evaluationB = createHardeningEvaluation($queue, $employeeB, $supervisorB);

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    return compact(
        'queue',
        'supervisorA',
        'supervisorB',
        'teamA',
        'teamB',
        'agentUserA',
        'agentUserB',
        'employeeA',
        'employeeB',
        'evaluationA',
        'evaluationAInProgress',
        'evaluationB',
        'auditor',
    );
}

it('bloquea precargas de coaching y calibración fuera del alcance', function () {
    [
        'supervisorA' => $supervisorA,
        'evaluationB' => $evaluationB,
    ] = qualityHardeningFixture();

    $this->actingAs($supervisorA)
        ->get(route('quality.coaching.create', ['evaluation' => $evaluationB->id]))
        ->assertNotFound();

    $this->actingAs($supervisorA)
        ->get(route('quality.calibrations.create', ['evaluacion' => $evaluationB->id]))
        ->assertNotFound();
});

it('bloquea empleados y evaluaciones ajenas en planes de mejora', function () {
    [
        'supervisorA' => $supervisorA,
        'employeeB' => $employeeB,
        'evaluationB' => $evaluationB,
    ] = qualityHardeningFixture();

    $this->actingAs($supervisorA)
        ->get(route('quality.coaching.plans.create', ['employee' => $employeeB->id]))
        ->assertNotFound();

    $this->actingAs($supervisorA)
        ->get(route('quality.coaching.plans.create', [
            'employee' => $employeeB->id,
            'evaluation' => $evaluationB->id,
        ]))
        ->assertNotFound();
});

it('bloquea feedback y calibración legada fuera del alcance', function () {
    [
        'supervisorA' => $supervisorA,
        'evaluationB' => $evaluationB,
    ] = qualityHardeningFixture();

    $this->actingAs($supervisorA)
        ->get(route('quality.feedback.create', $evaluationB))
        ->assertForbidden();

    $this->actingAs($supervisorA)
        ->get(route('quality.calibrations.legacy', $evaluationB))
        ->assertForbidden();
});

it('permite al auditor consultar globalmente sin capacidades de escritura', function () {
    [
        'auditor' => $auditor,
        'evaluationA' => $evaluationA,
        'evaluationB' => $evaluationB,
    ] = qualityHardeningFixture();

    expect(Gate::forUser($auditor)->allows('view', $evaluationA))->toBeTrue()
        ->and(Gate::forUser($auditor)->allows('view', $evaluationB))->toBeTrue()
        ->and(Gate::forUser($auditor)->allows('evaluate', $evaluationA))->toBeFalse()
        ->and(Gate::forUser($auditor)->allows('reopen', $evaluationA))->toBeFalse()
        ->and(Gate::forUser($auditor)->allows('delete', $evaluationA))->toBeFalse();

    $visibleIds = collect(app(EvaluationRepositoryInterface::class)
        ->paginated([], 'dteval', 'desc', $auditor)
        ->items())
        ->pluck('id');

    expect($visibleIds)->toContain($evaluationA->id, $evaluationB->id);
});

it('restringe al agente a sus propias evaluaciones completadas', function () {
    [
        'agentUserA' => $agentUserA,
        'evaluationA' => $evaluationA,
        'evaluationAInProgress' => $evaluationAInProgress,
    ] = qualityHardeningFixture();

    expect(Gate::forUser($agentUserA)->allows('view', $evaluationA))->toBeTrue()
        ->and(Gate::forUser($agentUserA)->allows('view', $evaluationAInProgress))->toBeFalse();

    $this->actingAs($agentUserA)
        ->get(route('quality.evaluations.result', $evaluationAInProgress->id))
        ->assertForbidden();

    $this->actingAs($agentUserA)
        ->get(route('quality.evaluations.show', $evaluationAInProgress->id))
        ->assertForbidden();

    $this->actingAs($agentUserA)
        ->get(route('quality.evaluations.result', $evaluationA->id))
        ->assertOk();
});

it('rechaza acciones de escritura sobre recursos de otro equipo', function () {
    [
        'supervisorA' => $supervisorA,
        'employeeB' => $employeeB,
        'evaluationB' => $evaluationB,
    ] = qualityHardeningFixture();

    $this->actingAs($supervisorA);

    expect(fn () => app(CreateCoachingSessionAction::class)->execute(new CreateCoachingSessionDTO(
        evaluation_id: $evaluationB->id,
        owner_id: $supervisorA->id,
        created_by: $supervisorA->id,
    )))->toThrow(ModelNotFoundException::class);

    expect(fn () => app(StoreFeedbackAction::class)->execute(new CreateFeedbackDTO(
        evaluation_id: $evaluationB->id,
        obsfeed: 'Intento fuera de alcance',
        created_by: $supervisorA->id,
    )))->toThrow(ModelNotFoundException::class);

    expect(fn () => app(StoreCalibrationAction::class)->execute(new CreateCalibrationDTO(
        evaluation_id: $evaluationB->id,
        score_nuevo: 100,
        created_by: $supervisorA->id,
    )))->toThrow(ModelNotFoundException::class);

    expect(fn () => app(CreateCalibrationSessionAction::class)->execute(new CreateCalibrationSessionDTO(
        source_evaluation_id: $evaluationB->id,
        facilitator_id: $supervisorA->id,
        created_by: $supervisorA->id,
        title: 'Sesión fuera de alcance',
        participants: [],
    )))->toThrow(InvalidArgumentException::class);

    expect(fn () => app(CreateImprovementPlanAction::class)->execute(new CreateImprovementPlanDTO(
        employee_id: $employeeB->id,
        owner_id: $supervisorA->id,
        created_by: $supervisorA->id,
        title: 'Plan fuera de alcance',
        problem: 'Problema',
        objective: 'Objetivo',
        indicator: 'Indicador',
        start_date: now()->toDateString(),
        due_date: now()->addMonth()->toDateString(),
        actions: [],
    )))->toThrow(AuthorizationException::class);
});

it('exige reports.export además del acceso al resultado', function () {
    ['queue' => $queue, 'employeeA' => $employeeA] = qualityHardeningFixture();

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('quality.evaluations.view');

    $evaluation = createHardeningEvaluation($queue, $employeeA, $viewer);

    expect($viewer->can('reports.export'))->toBeFalse();

    Livewire::actingAs($viewer)
        ->test(EvaluationResult::class, ['evaluation' => $evaluation])
        ->call('exportPdf')
        ->assertForbidden();
});

it('permite exportar solo con acceso al resultado y reports.export', function () {
    ['queue' => $queue, 'employeeA' => $employeeA] = qualityHardeningFixture();

    $exporter = User::factory()->create();
    $exporter->givePermissionTo(['quality.evaluations.view', 'reports.export']);

    $evaluation = createHardeningEvaluation($queue, $employeeA, $exporter);

    Livewire::actingAs($exporter)
        ->test(EvaluationResult::class, ['evaluation' => $evaluation])
        ->call('exportPdf')
        ->assertFileDownloaded();
});
