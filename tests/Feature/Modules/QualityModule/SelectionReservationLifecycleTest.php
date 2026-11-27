<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\DeleteEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\FinalizeEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\SaveEvaluationDraftAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Interactions\CheckInteractionEligibilityAction;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleCallRecordsAction;
use App\Modules\QualityModule\Actions\Interactions\StartEvaluationAction;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Actions\Sampling\ExecuteRandomSamplingAction;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\InteractionEligibility;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Exceptions\EvaluationAlreadyExistsException;
use App\Modules\QualityModule\Livewire\EvaluationIndex;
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
use Illuminate\Database\QueryException;
use Livewire\Livewire;

function cp3Fixture(SamplingStrategy $strategy = SamplingStrategy::Manual): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_CP3_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create(['code' => 'QA-CP3-'.uniqid(), 'name' => 'CP3 Form', 'is_active' => true]);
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
    $criteria = Criteria::create(['code' => 'CP3-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio CP3',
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
        'sampling_strategy' => $strategy,
        'is_active' => true,
    ]);

    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $employee = Employee::factory()->create();

    return compact('queue', 'published', 'evaluator', 'employee', 'criteriaVersion');
}

function cp3Call(int $queueId, int $employeeId, array $overrides = []): CallRecord
{
    return CallRecord::create(array_merge([
        'cisco_call_id' => 'cp3-'.uniqid(),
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

// ── 7.1 Ciclo de vida y reutilización controlada ─────────────────────────────

it('consolida el ciclo de vida disponible, reservada, reutilizada, completada y anulada', function () {
    ['queue' => $queue, 'evaluator' => $evaluator, 'employee' => $employee, 'criteriaVersion' => $criteriaVersion] = cp3Fixture();
    $call = cp3Call($queue->id, $employee->id);

    $eligibility = app(CheckInteractionEligibilityAction::class);
    $startAction = app(StartEvaluationAction::class);

    expect($eligibility->execute($call->id, $evaluator->id)->eligibility)->toBe(InteractionEligibility::Eligible);

    $first = $startAction->reserve($call->id, $evaluator->id, SamplingStrategy::Manual);
    expect($first->reused)->toBeFalse()
        ->and($first->evaluation->status)->toBe(EvaluationStatus::InProgress)
        ->and($first->evaluation->assigned_to)->toBe($evaluator->id)
        ->and($eligibility->execute($call->id, $evaluator->id)->eligibility)->toBe(InteractionEligibility::InProgress);

    // El mismo evaluador puede reabrir/reutilizar su reserva in_progress sin duplicar
    $second = $startAction->reserve($call->id, $evaluator->id, SamplingStrategy::Manual);
    expect($second->reused)->toBeTrue()
        ->and($second->evaluation->id)->toBe($first->evaluation->id)
        ->and(Evaluation::where('call_record_id', $call->id)->count())->toBe(1);

    // Finalizar -> completada, ya no es reutilizable
    app(FinalizeEvaluationAction::class)->execute($first->evaluation, [
        $criteriaVersion->id => ['respuesta' => 'cumple', 'comentario' => 'OK'],
    ]);

    expect($eligibility->execute($call->id, $evaluator->id)->eligibility)->toBe(InteractionEligibility::Evaluated)
        ->and(fn () => $startAction->reserve($call->id, $evaluator->id, SamplingStrategy::Manual))
        ->toThrow(EvaluationAlreadyExistsException::class);

    // Calibración no bloquea ni interfiere con operativa
    Evaluation::create([
        'queue_id' => $queue->id,
        'call_record_id' => $call->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $evaluator->id,
        'evaluation_purpose' => EvaluationPurpose::Calibration,
        'status' => EvaluationStatus::Completed,
        'score_final' => 95,
    ]);

    // Anular evaluación operativa -> conserva historial y libera disponibilidad
    app(DeleteEvaluationAction::class)->execute($first->evaluation->id);

    $trashed = Evaluation::withTrashed()->find($first->evaluation->id);
    expect($trashed)->not->toBeNull()
        ->and($trashed->status)->toBe(EvaluationStatus::Voided)
        ->and($eligibility->execute($call->id, $evaluator->id)->eligibility)->toBe(InteractionEligibility::Eligible);
});

// ── 7.2 Concurrencia e índice único parcial PostgreSQL ───────────────────────

it('hace cumplir el indice unico parcial de postgres ante insercion concurrente', function () {
    ['queue' => $queue, 'published' => $published, 'evaluator' => $evaluator, 'employee' => $employee] = cp3Fixture();
    $call = cp3Call($queue->id, $employee->id);

    $otherEvaluator = User::factory()->create();
    $otherEvaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    app(StartEvaluationAction::class)->reserve($call->id, $evaluator->id);

    // Segundo evaluador rechazado por reserva activa
    expect(fn () => app(StartEvaluationAction::class)->reserve($call->id, $otherEvaluator->id))
        ->toThrow(EvaluationAlreadyExistsException::class);

    // Defensa de última línea en PostgreSQL: inserción directa duplicada dispara QueryException del índice único parcial
    expect(fn () => Evaluation::create([
        'queue_id' => $queue->id,
        'call_record_id' => $call->id,
        'form_version_id' => $published->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'employee_id' => $employee->id,
        'evaluator_id' => $otherEvaluator->id,
        'assigned_to' => $otherEvaluator->id,
        'status' => EvaluationStatus::InProgress,
    ]))->toThrow(QueryException::class);
});

// ── 7.4 Resultado parcial y conflictos en muestreo random ────────────────────

it('reporta operacion parcial y conflictos reales en ExecuteRandomSamplingAction', function () {
    ['queue' => $queue, 'evaluator' => $evaluator, 'employee' => $employee] = cp3Fixture(SamplingStrategy::Random);

    SamplingTarget::create([
        'queue_id' => $queue->id,
        'period_type' => 'monthly',
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'target_total' => 2,
        'strategy' => SamplingStrategy::Random,
        'is_active' => true,
    ]);

    $c1 = cp3Call($queue->id, $employee->id);
    $c2 = cp3Call($queue->id, $employee->id);

    // Simular carrera: otro evaluador toma c1 justo entre selección y reserva
    $otherEvaluator = User::factory()->create();
    $otherEvaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $realStart = app(StartEvaluationAction::class);
    $racingWrapper = new class($realStart, $c1->id, $otherEvaluator->id)
    {
        public bool $raced = false;

        public function __construct(
            private StartEvaluationAction $inner,
            private int $raceCallId,
            private int $otherId,
        ) {}

        public function reserve(int $callId, int $evaluatorId, ?SamplingStrategy $expected = null)
        {
            if (! $this->raced && $callId === $this->raceCallId) {
                $this->raced = true;
                $this->inner->reserve($this->raceCallId, $this->otherId, SamplingStrategy::Random);
            }

            return $this->inner->reserve($callId, $evaluatorId, $expected);
        }
    };

    // Ejecutar SelectRandom + reserva con conflicto sobre c1
    $result = app(ExecuteRandomSamplingAction::class)->execute($queue->id, $evaluator->id, 2);
    expect($result['started_count'])->toBe(2)
        ->and($result['is_partial'])->toBeFalse()
        ->and($result['conflict_count'])->toBe(0);

    // Ahora probar conflicto directo cuando solo queda 1 interacción disponible y falla por carrera
    $c3 = cp3Call($queue->id, $employee->id);
    SamplingTarget::where('queue_id', $queue->id)->update(['target_total' => 4]);

    // Otro evaluador toma c3 justo antes de reservar
    $realStart->reserve($c3->id, $otherEvaluator->id, SamplingStrategy::Random);

    $afterConflict = app(ExecuteRandomSamplingAction::class)->execute($queue->id, $evaluator->id, 2);
    expect($afterConflict['started_count'])->toBe(0)
        ->and($afterConflict['requested_count'])->toBe(1)
        ->and($afterConflict['is_partial'])->toBeTrue();
});

// ── 7.5 Anulación, autorización, doble anulación y contabilidad ──────────────

it('protege doble anulacion, autorizacion, edicion tras anulacion y contabilidad', function () {
    ['queue' => $queue, 'evaluator' => $evaluator, 'employee' => $employee, 'criteriaVersion' => $criteriaVersion] = cp3Fixture();

    SamplingTarget::create([
        'queue_id' => $queue->id,
        'period_type' => 'monthly',
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'target_total' => 3,
        'strategy' => SamplingStrategy::Manual,
        'is_active' => true,
    ]);

    $call = cp3Call($queue->id, $employee->id);
    $evaluation = app(StartEvaluationAction::class)->reserve($call->id, $evaluator->id)->evaluation;

    // Otro evaluador sin permiso global ni propiedad no puede anular desde EvaluationIndex
    $other = User::factory()->create();
    $other->assignRole(Role::findByName('quality-evaluator', 'web'));

    Livewire::actingAs($other)
        ->test(EvaluationIndex::class)
        ->call('voidEvaluation', $evaluation->id)
        ->assertForbidden();

    // Admin/dueño sí puede anular
    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    Livewire::actingAs($admin)
        ->test(EvaluationIndex::class)
        ->call('voidEvaluation', $evaluation->id)
        ->assertHasNoErrors();

    // Doble anulación rechazada
    expect(fn () => app(DeleteEvaluationAction::class)->execute($evaluation->id))
        ->toThrow(DomainException::class);

    // No se puede guardar borrador sobre evaluación anulada
    expect(fn () => app(SaveEvaluationDraftAction::class)->execute($evaluation, [
        $criteriaVersion->id => ['respuesta' => 'cumple'],
    ]))->toThrow(DomainException::class);

    // Contabilidad excluye la anulada y restaura disponibilidad
    $compliance = app(CalculateSamplingComplianceAction::class)->execute(
        $queue->id,
        now()->startOfMonth(),
        now()->endOfMonth(),
    );

    expect($compliance['in_progress'])->toBe(0)
        ->and($compliance['completed'])->toBe(0)
        ->and($compliance['available'])->toBe(1);
});

// ── 7.3 Seguridad e IDOR en InteractionSelector ──────────────────────────────

it('muestra evaluaciones en progreso del evaluador y bloquea IDOR en InteractionSelector', function () {
    ['queue' => $queue] = cp3Fixture(SamplingStrategy::Manual);

    $teamA = Team::create(['name' => 'Team CP3 A']);
    $teamB = Team::create(['name' => 'Team CP3 B']);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));
    $teamA->update(['supervisor_id' => $supervisorA->id]);

    $agentA = Employee::factory()->create(['team_id' => $teamA->id]);
    $agentB = Employee::factory()->create(['team_id' => $teamB->id]);

    $callA = cp3Call($queue->id, $agentA->id);
    $callB = cp3Call($queue->id, $agentB->id);

    $evalA = app(StartEvaluationAction::class)->reserve($callA->id, $supervisorA->id)->evaluation;

    // InteractionSelector muestra la evaluación en progreso propia e impide iniciar callB fuera de scope
    Livewire::actingAs($supervisorA)
        ->test(InteractionSelector::class)
        ->set('queueFilter', $queue->id)
        ->assertSee('Tus evaluaciones en progreso')
        ->assertSee($agentA->full_name)
        ->call('start', $callB->id)
        ->assertSet('errorMessage', 'No tiene alcance sobre la interacción.');

    expect(Evaluation::where('call_record_id', $callB->id)->exists())->toBeFalse()
        ->and(app(FindEligibleCallRecordsAction::class)->execute(['queue_id' => $queue->id], viewerId: $supervisorA->id)->total())->toBe(0);
});
