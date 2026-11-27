<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use App\Modules\QualityModule\Actions\Evaluations\FinalizeEvaluationAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Interactions\StartEvaluationAction;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Actions\Sampling\ExecuteRandomSamplingAction;
use App\Modules\QualityModule\Actions\Sampling\ResolveSamplingStrategyAction;
use App\Modules\QualityModule\Actions\Sampling\SelectRandomInteractionsAction;
use App\Modules\QualityModule\Actions\StoreEvaluationAction;
use App\Modules\QualityModule\DTOs\CreateEvaluationDTO;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Exceptions\EvaluationAlreadyExistsException;
use App\Modules\QualityModule\Livewire\InteractionSelector;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

function samplingQueueFixture(SamplingStrategy $strategy = SamplingStrategy::Manual): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_CP2_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create(['code' => 'QA-CP2-'.uniqid(), 'name' => 'CP2 Form', 'is_active' => true]);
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
    $criteria = Criteria::create(['code' => 'CP2-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio CP2',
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

    $config = QueueConfiguration::create([
        'queue_id' => $queue->id,
        'form_version_id' => $published->id,
        'sampling_strategy' => $strategy,
        'is_active' => true,
    ]);

    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $employee = Employee::factory()->create();

    return compact('queue', 'published', 'config', 'evaluator', 'employee', 'criteriaVersion');
}

function makeCp2Call(int $queueId, int $employeeId, array $overrides = []): CallRecord
{
    return CallRecord::create(array_merge([
        'cisco_call_id' => 'cp2-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queueId,
        'phone_number' => '555-'.random_int(1000, 9999),
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employeeId,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ], $overrides));
}

// ── 7.1 Pruebas de estrategia ────────────────────────────────────────────────

it('resuelve estrategias manual y random como soportadas y rechaza stratified y risk_based', function () {
    ['queue' => $manualQueue] = samplingQueueFixture(SamplingStrategy::Manual);
    ['queue' => $randomQueue] = samplingQueueFixture(SamplingStrategy::Random);
    ['queue' => $stratifiedQueue] = samplingQueueFixture(SamplingStrategy::Stratified);
    ['queue' => $riskQueue] = samplingQueueFixture(SamplingStrategy::RiskBased);

    $resolver = app(ResolveSamplingStrategyAction::class);

    $manual = $resolver->execute($manualQueue->id);
    $random = $resolver->execute($randomQueue->id);
    $stratified = $resolver->execute($stratifiedQueue->id);
    $risk = $resolver->execute($riskQueue->id);

    expect($manual->isValid)->toBeTrue()->and($manual->isSupported)->toBeTrue()->and($manual->strategy)->toBe(SamplingStrategy::Manual)
        ->and($random->isValid)->toBeTrue()->and($random->isSupported)->toBeTrue()->and($random->strategy)->toBe(SamplingStrategy::Random)
        ->and($stratified->isValid)->toBeTrue()->and($stratified->isSupported)->toBeFalse()->and($stratified->reason)->toBe('unsupported_strategy')
        ->and($risk->isValid)->toBeTrue()->and($risk->isSupported)->toBeFalse()->and($risk->reason)->toBe('unsupported_strategy');
});

it('detecta sin configuracion, configuracion inactiva, vencida y contradictoria', function () {
    $resolver = app(ResolveSamplingStrategyAction::class);

    $unconfigured = CallQueue::create(['name' => 'CSQ_NOCONF_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);
    expect($resolver->execute($unconfigured->id)->isValid)->toBeFalse()
        ->and($resolver->execute($unconfigured->id)->reason)->toBe('no_configuration');

    ['queue' => $inactiveQueue, 'config' => $inactiveConfig] = samplingQueueFixture(SamplingStrategy::Manual);
    $inactiveConfig->update(['is_active' => false]);
    expect($resolver->execute($inactiveQueue->id)->isValid)->toBeFalse()
        ->and($resolver->execute($inactiveQueue->id)->reason)->toBe('inactive_configuration');

    ['queue' => $expiredQueue, 'config' => $expiredConfig] = samplingQueueFixture(SamplingStrategy::Manual);
    $expiredConfig->update(['valid_to' => now()->subDay()->toDateString()]);
    expect($resolver->execute($expiredQueue->id)->isValid)->toBeFalse()
        ->and($resolver->execute($expiredQueue->id)->reason)->toBe('expired_configuration');

    ['queue' => $conflictQueue] = samplingQueueFixture(SamplingStrategy::Manual);
    SamplingTarget::create([
        'queue_id' => $conflictQueue->id,
        'period_type' => 'monthly',
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'target_total' => 5,
        'strategy' => SamplingStrategy::Random,
        'is_active' => true,
    ]);

    $conflict = $resolver->execute($conflictQueue->id);
    expect($conflict->isValid)->toBeFalse()
        ->and($conflict->isContradictory)->toBeTrue()
        ->and($conflict->reason)->toBe('contradictory_configuration');
});

// ── 7.2 Pruebas manuales ─────────────────────────────────────────────────────

it('ejecuta seleccion manual respetando estrategia y rechazando manual en cola random o no soportada', function () {
    ['queue' => $manualQueue, 'evaluator' => $evaluator, 'employee' => $employee] = samplingQueueFixture(SamplingStrategy::Manual);
    $manualCall = makeCp2Call($manualQueue->id, $employee->id);

    $evaluation = app(StartEvaluationAction::class)->execute($manualCall->id, $evaluator->id, SamplingStrategy::Manual);
    expect($evaluation->status)->toBe(EvaluationStatus::InProgress);

    ['queue' => $randomQueue] = samplingQueueFixture(SamplingStrategy::Random);
    $randomCall = makeCp2Call($randomQueue->id, $employee->id);

    expect(fn () => app(StartEvaluationAction::class)->execute($randomCall->id, $evaluator->id, SamplingStrategy::Manual))
        ->toThrow(InvalidArgumentException::class);

    ['queue' => $stratifiedQueue] = samplingQueueFixture(SamplingStrategy::Stratified);
    $stratifiedCall = makeCp2Call($stratifiedQueue->id, $employee->id);

    expect(fn () => app(StartEvaluationAction::class)->execute($stratifiedCall->id, $evaluator->id))
        ->toThrow(InvalidArgumentException::class);
});

it('permite iniciar evaluacion manual desde InteractionSelector y bloquea cola random en UI', function () {
    ['queue' => $manualQueue, 'evaluator' => $evaluator, 'employee' => $employee] = samplingQueueFixture(SamplingStrategy::Manual);
    $call = makeCp2Call($manualQueue->id, $employee->id);

    Livewire::actingAs($evaluator)
        ->test(InteractionSelector::class)
        ->set('queueFilter', $manualQueue->id)
        ->call('start', $call->id)
        ->assertRedirect();

    expect(Evaluation::where('call_record_id', $call->id)->exists())->toBeTrue();

    ['queue' => $randomQueue] = samplingQueueFixture(SamplingStrategy::Random);
    $randomCall = makeCp2Call($randomQueue->id, $employee->id);

    Livewire::actingAs($evaluator)
        ->test(InteractionSelector::class)
        ->set('queueFilter', $randomQueue->id)
        ->assertSee('Ejecutar muestreo aleatorio')
        ->assertSee('No manual');
});

// ── 7.3 Pruebas aleatorias ───────────────────────────────────────────────────

it('ejecuta seleccion aleatoria real sin duplicados ni no elegibles y respeta universo menor o vacio', function () {
    ['queue' => $queue, 'evaluator' => $evaluator, 'employee' => $employee] = samplingQueueFixture(SamplingStrategy::Random);
    $excludedEmployee = Employee::factory()->create();

    SamplingTarget::create([
        'queue_id' => $queue->id,
        'period_type' => 'monthly',
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'target_total' => 3,
        'strategy' => SamplingStrategy::Random,
        'exclusions' => ['employee_ids' => [$excludedEmployee->id]],
        'is_active' => true,
    ]);

    $eligibleCalls = collect(range(1, 5))->map(
        fn (int $i) => makeCp2Call($queue->id, $employee->id, ['ivr_started_at' => now()->subMinutes(60 - $i)])
    );
    $excludedCall = makeCp2Call($queue->id, $excludedEmployee->id);
    $openCall = makeCp2Call($queue->id, $employee->id, ['status' => 'open', 'closed_at' => null]);

    $selectAction = app(SelectRandomInteractionsAction::class);

    // Muestreo estadístico controlado: múltiples corridas no siempre devuelven el mismo orden cronológico
    $distinctSets = [];
    for ($run = 0; $run < 12; $run++) {
        $result = $selectAction->execute($queue->id, $evaluator->id);
        $ids = $result->selected->pluck('id')->all();

        expect($ids)->toHaveCount(3)
            ->and(array_unique($ids))->toHaveCount(3)
            ->and($ids)->not->toContain($excludedCall->id)
            ->and($ids)->not->toContain($openCall->id);

        foreach ($ids as $id) {
            expect($eligibleCalls->pluck('id'))->toContain($id);
        }

        sort($ids);
        $distinctSets[implode(',', $ids)] = true;
    }

    expect(count($distinctSets))->toBeGreaterThan(1);

    // Iniciar evaluaciones aleatorias y verificar que la siguiente corrida no repite ni excede la meta
    $executed = app(ExecuteRandomSamplingAction::class)->execute($queue->id, $evaluator->id);
    expect($executed['evaluations'])->toHaveCount(3);

    $afterTarget = $selectAction->execute($queue->id, $evaluator->id);
    expect($afterTarget->selected)->toBeEmpty()
        ->and($afterTarget->pendingToStart)->toBe(0);
});

it('maneja universo menor al objetivo y universo vacio en seleccion aleatoria', function () {
    ['queue' => $queue, 'evaluator' => $evaluator, 'employee' => $employee] = samplingQueueFixture(SamplingStrategy::Random);

    SamplingTarget::create([
        'queue_id' => $queue->id,
        'period_type' => 'monthly',
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'target_total' => 5,
        'strategy' => SamplingStrategy::Random,
        'is_active' => true,
    ]);

    $selectAction = app(SelectRandomInteractionsAction::class);

    $empty = $selectAction->execute($queue->id, $evaluator->id);
    expect($empty->selected)->toBeEmpty()->and($empty->availableCount)->toBe(0);

    makeCp2Call($queue->id, $employee->id);
    makeCp2Call($queue->id, $employee->id);

    $partial = $selectAction->execute($queue->id, $evaluator->id);
    expect($partial->selected)->toHaveCount(2)
        ->and($partial->availableCount)->toBe(2)
        ->and($partial->pendingToStart)->toBe(5);
});

// ── 7.4 Pruebas de contabilidad ──────────────────────────────────────────────

it('diferencia en progreso, completadas, anuladas, sobrecumplimiento y excluye calibraciones', function () {
    ['queue' => $queue, 'evaluator' => $evaluator, 'employee' => $employee, 'criteriaVersion' => $criteriaVersion] = samplingQueueFixture(SamplingStrategy::Manual);

    SamplingTarget::create([
        'queue_id' => $queue->id,
        'period_type' => 'monthly',
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'target_total' => 3,
        'strategy' => SamplingStrategy::Manual,
        'is_active' => true,
    ]);

    $c1 = makeCp2Call($queue->id, $employee->id);
    $c2 = makeCp2Call($queue->id, $employee->id);
    $c3 = makeCp2Call($queue->id, $employee->id);
    $c4 = makeCp2Call($queue->id, $employee->id);

    $e1 = app(StartEvaluationAction::class)->execute($c1->id, $evaluator->id);
    $e2 = app(StartEvaluationAction::class)->execute($c2->id, $evaluator->id);

    // Anulada no debe contar
    $e3 = app(StartEvaluationAction::class)->execute($c3->id, $evaluator->id);
    $e3->update(['status' => EvaluationStatus::Voided]);

    // Calibración no debe contar como operativa
    Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $evaluator->id,
        'evaluation_purpose' => EvaluationPurpose::Calibration,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'status' => EvaluationStatus::Completed,
        'score_final' => 95,
    ]);

    // Finalizar solo e1 (1 completada, 1 en progreso, 1 disponible c4 + c3 re-elegible)
    app(FinalizeEvaluationAction::class)->execute($e1, [
        $criteriaVersion->id => ['respuesta' => 'cumple', 'comentario' => 'OK'],
    ]);

    $compliance = app(CalculateSamplingComplianceAction::class)->execute(
        $queue->id,
        now()->startOfMonth(),
        now()->endOfMonth(),
    );

    expect($compliance['target'])->toBe(3)
        ->and($compliance['completed'])->toBe(1)
        ->and($compliance['in_progress'])->toBe(1)
        ->and($compliance['pending_to_complete'])->toBe(2)
        ->and($compliance['pending_to_start'])->toBe(1)
        ->and($compliance['overcompliance'])->toBe(0)
        ->and($compliance['available'])->toBe(2);

    $dashboard = app(BuildQualityDashboardAction::class)->execute([
        'queue_id' => $queue->id,
        'date_from' => now()->startOfMonth()->toDateString(),
        'date_to' => now()->endOfMonth()->toDateString(),
    ]);

    expect($dashboard['completed'])->toBe(1)
        ->and($dashboard['in_progress'])->toBe(1)
        ->and($dashboard['pending_to_start'])->toBe(1)
        ->and($dashboard['overcompliance'])->toBe(0);

    // Sobrecumplimiento (completar 4 sobre meta 3 -> overcompliance = 1)
    app(FinalizeEvaluationAction::class)->execute($e2, [
        $criteriaVersion->id => ['respuesta' => 'cumple', 'comentario' => 'OK'],
    ]);
    $e3New = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $evaluator->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'status' => EvaluationStatus::Completed,
        'score_final' => 90,
    ]);
    $e4 = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $evaluator->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'status' => EvaluationStatus::Completed,
        'score_final' => 92,
    ]);

    $over = app(CalculateSamplingComplianceAction::class)->execute(
        $queue->id,
        now()->startOfMonth(),
        now()->endOfMonth(),
    );

    expect($over['completed'])->toBe(4)
        ->and($over['pending_to_complete'])->toBe(0)
        ->and($over['overcompliance'])->toBe(1);
});

// ── 7.5 Pruebas de integridad y scope ────────────────────────────────────────

it('protege duplicados concurrentes, scope de evaluador/supervisor y StoreEvaluationAction', function () {
    ['queue' => $queue, 'published' => $published, 'criteriaVersion' => $criteriaVersion] = samplingQueueFixture(SamplingStrategy::Manual);

    $teamA = Team::create(['name' => 'Team A']);
    $teamB = Team::create(['name' => 'Team B']);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));
    $teamA->update(['supervisor_id' => $supervisorA->id]);

    $agentA = Employee::factory()->create(['team_id' => $teamA->id]);
    $agentB = Employee::factory()->create(['team_id' => $teamB->id]);

    $callA = makeCp2Call($queue->id, $agentA->id);
    $callB = makeCp2Call($queue->id, $agentB->id);

    // Supervisor A puede evaluar a su equipo, pero no a Team B
    $evalA = app(StartEvaluationAction::class)->execute($callA->id, $supervisorA->id);
    expect($evalA->employee_id)->toBe($agentA->id);

    expect(fn () => app(StartEvaluationAction::class)->execute($callB->id, $supervisorA->id))
        ->toThrow(AuthorizationException::class);

    // Otro evaluador no puede tomar una interacción ya tomada por Supervisor A
    $otherEvaluator = User::factory()->create();
    $otherEvaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    expect(fn () => app(StartEvaluationAction::class)->execute($callA->id, $otherEvaluator->id))
        ->toThrow(EvaluationAlreadyExistsException::class);

    // StoreEvaluationAction también respeta scope y elegibilidad para call_record_id
    $dtoOutOfScope = new CreateEvaluationDTO(
        queue_id: $queue->id,
        employee_id: $agentB->id,
        evaluator_id: $supervisorA->id,
        call_record_id: $callB->id,
        form_version_id: $published->id,
        scores: [['criteria_version_id' => $criteriaVersion->id, 'respuesta' => 'cumple']],
    );

    expect(fn () => app(StoreEvaluationAction::class)->execute($dtoOutOfScope))
        ->toThrow(AuthorizationException::class);
});
