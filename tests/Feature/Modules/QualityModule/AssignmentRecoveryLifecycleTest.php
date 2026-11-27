<?php

declare(strict_types=1);

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\DeleteEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\AssignEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\FinalizeEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\FindRecoverableEvaluationsAction;
use App\Modules\QualityModule\Actions\Evaluations\ReassignEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\SaveEvaluationDraftAction;
use App\Modules\QualityModule\Actions\Evaluations\StartAssignedEvaluationAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Interactions\StartEvaluationAction;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Livewire\EvaluationIndex;
use App\Modules\QualityModule\Livewire\EvaluationStation;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

function cp4Fixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_CP4_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create(['code' => 'QA-CP4-'.uniqid(), 'name' => 'CP4 Form', 'is_active' => true]);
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
    $criteria = Criteria::create(['code' => 'CP4-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio CP4',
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
        'sampling_strategy' => SamplingStrategy::Manual,
        'is_active' => true,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $evalA = User::factory()->create();
    $evalA->assignRole(Role::findByName('quality-evaluator', 'web'));

    $evalB = User::factory()->create();
    $evalB->assignRole(Role::findByName('quality-evaluator', 'web'));

    $employee = Employee::factory()->create();

    return compact('queue', 'published', 'admin', 'evalA', 'evalB', 'employee', 'criteriaVersion');
}

function cp4Call(int $queueId, int $employeeId): CallRecord
{
    return CallRecord::create([
        'cisco_call_id' => 'cp4-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queueId,
        'phone_number' => '555-'.random_int(1000, 9999),
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employeeId,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);
}

it('asigna evaluacion en estado pending con due_at a 5 dias y permite inicio solo al asignado', function () {
    ['queue' => $queue, 'admin' => $admin, 'evalA' => $evalA, 'evalB' => $evalB, 'employee' => $employee] = cp4Fixture();
    $call = cp4Call($queue->id, $employee->id);

    $assigned = app(AssignEvaluationAction::class)->execute($call->id, $evalA->id, $admin->id);

    expect($assigned->status)->toBe(EvaluationStatus::Pending)
        ->and($assigned->assigned_to)->toBe($evalA->id)
        ->and($assigned->evaluator_id)->toBe($admin->id)
        ->and($assigned->due_at)->not->toBeNull()
        ->and((int) now()->diffInDays($assigned->due_at, false))->toBeGreaterThanOrEqual(4);

    expect(AuditLog::where('entity_id', $assigned->id)->where('action', 'assigned')->exists())->toBeTrue();

    // Eval B no puede iniciar ni robar la evaluación asignada a Eval A
    expect(fn () => app(StartAssignedEvaluationAction::class)->execute($assigned, $evalB->id))
        ->toThrow(AuthorizationException::class);

    // Eval A abre EvaluationStation -> transiciona Pending a InProgress
    Livewire::actingAs($evalA)
        ->test(EvaluationStation::class, ['evaluation' => $assigned])
        ->assertOk();

    expect($assigned->fresh()->status)->toBe(EvaluationStatus::InProgress);
});

it('reasigna evaluacion preservando due_at, bloqueando al evaluador anterior y conservando contabilidad', function () {
    ['queue' => $queue, 'admin' => $admin, 'evalA' => $evalA, 'evalB' => $evalB, 'employee' => $employee, 'criteriaVersion' => $criteriaVersion] = cp4Fixture();

    SamplingTarget::create([
        'queue_id' => $queue->id,
        'period_type' => 'monthly',
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'target_total' => 2,
        'strategy' => SamplingStrategy::Manual,
        'is_active' => true,
    ]);

    $call = cp4Call($queue->id, $employee->id);
    $evaluation = app(StartEvaluationAction::class)->reserve($call->id, $evalA->id)->evaluation;
    $originalDueAt = $evaluation->due_at->toIso8601String();

    $reassigned = app(ReassignEvaluationAction::class)->execute($evaluation, $evalB->id, $admin->id, 'Balanceo de carga');

    expect($reassigned->assigned_to)->toBe($evalB->id)
        ->and($reassigned->due_at->toIso8601String())->toBe($originalDueAt)
        ->and($reassigned->call_record_id)->toBe($call->id)
        ->and($reassigned->status)->toBe(EvaluationStatus::InProgress);

    expect(AuditLog::where('entity_id', $evaluation->id)->where('action', 'reassigned')->exists())->toBeTrue();

    // Evaluador anterior (evalA) pierde acceso de edición, guardado y finalización
    expect($evalA->can('evaluate', $reassigned))->toBeFalse()
        ->and($evalB->can('evaluate', $reassigned))->toBeTrue();

    expect(fn () => app(SaveEvaluationDraftAction::class)->execute($reassigned, [
        $criteriaVersion->id => ['respuesta' => 'cumple'],
    ], [], null, false, $evalA->id))->toThrow(AuthorizationException::class);

    // Nuevo evaluador (evalB) puede finalizar
    $completed = app(FinalizeEvaluationAction::class)->execute($reassigned, [
        $criteriaVersion->id => ['respuesta' => 'cumple', 'comentario' => 'OK'],
    ], [], null, $evalB->id);

    expect($completed->status)->toBe(EvaluationStatus::Completed);

    // Evaluación completada no puede reasignarse
    expect(fn () => app(ReassignEvaluationAction::class)->execute($completed, $evalA->id, $admin->id))
        ->toThrow(DomainException::class);

    // Contabilidad consistente: 1 completada, 0 en progreso, sin doble conteo
    $compliance = app(CalculateSamplingComplianceAction::class)->execute($queue->id, now()->startOfMonth(), now()->endOfMonth());
    expect($compliance['completed'])->toBe(1)
        ->and($compliance['in_progress'])->toBe(0)
        ->and($compliance['pending_to_start'])->toBe(1);
});

it('identifica evaluaciones vencidas y recuperables sin mutar reservas ni liberar interacciones', function () {
    ['queue' => $queue, 'admin' => $admin, 'evalA' => $evalA, 'employee' => $employee] = cp4Fixture();
    $call = cp4Call($queue->id, $employee->id);

    $evaluation = app(AssignEvaluationAction::class)->execute($call->id, $evalA->id, $admin->id);
    $evaluation->forceFill([
        'due_at' => now()->subDays(2),
        'updated_at' => now()->subHours(30),
    ])->saveQuietly();

    $recoverable = app(FindRecoverableEvaluationsAction::class)->execute($admin, $queue->id);

    expect($recoverable)->toHaveCount(1)
        ->and($recoverable->first()->id)->toBe($evaluation->id)
        ->and($recoverable->first()->recovery_reasons)->toContain('overdue', 'pending_start');

    // No hubo mutación automática ni liberación de la llamada
    $fresh = $evaluation->fresh();
    expect($fresh->status)->toBe(EvaluationStatus::Pending)
        ->and($fresh->assigned_to)->toBe($evalA->id)
        ->and($fresh->deleted_at)->toBeNull();
});

it('protege IDOR de asignacion por equipo y respeta roles de auditor y supervisor', function () {
    ['queue' => $queue, 'admin' => $admin, 'evalA' => $evalA] = cp4Fixture();

    $teamA = Team::create(['name' => 'Team CP4 A']);
    $teamB = Team::create(['name' => 'Team CP4 B']);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));
    $teamA->update(['supervisor_id' => $supervisorA->id]);

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    $agentB = Employee::factory()->create(['team_id' => $teamB->id]);
    $callB = cp4Call($queue->id, $agentB->id);

    // Evaluación en Team B
    $evalTeamB = app(StartEvaluationAction::class)->reserve($callB->id, $admin->id)->evaluation;

    // Supervisor A no puede reasignar evaluación de Team B (IDOR bloqueado)
    expect(fn () => app(ReassignEvaluationAction::class)->execute($evalTeamB, $evalA->id, $supervisorA->id))
        ->toThrow(AuthorizationException::class);

    // Auditor puede ver pero no asignar ni evaluar
    expect($auditor->can('view', $evalTeamB))->toBeTrue()
        ->and($auditor->can('assign', $evalTeamB))->toBeFalse()
        ->and($auditor->can('evaluate', $evalTeamB))->toBeFalse();

    // Evaluación anulada no es reasignable
    app(DeleteEvaluationAction::class)->execute($evalTeamB->id);
    expect(fn () => app(ReassignEvaluationAction::class)->execute($evalTeamB, $evalA->id, $admin->id))
        ->toThrow(DomainException::class);
});

it('permite reasignar desde EvaluationIndex y muestra indicador de vencimiento', function () {
    ['queue' => $queue, 'admin' => $admin, 'evalA' => $evalA, 'evalB' => $evalB, 'employee' => $employee] = cp4Fixture();
    $call = cp4Call($queue->id, $employee->id);

    $evaluation = app(StartEvaluationAction::class)->reserve($call->id, $evalA->id)->evaluation;
    $evaluation->forceFill(['due_at' => now()->subDay()])->saveQuietly();

    Livewire::actingAs($admin)
        ->test(EvaluationIndex::class)
        ->assertSee('Vencida')
        ->call('openReassign', $evaluation->id)
        ->set('reassignToUserId', $evalB->id)
        ->set('reassignReason', 'Cobertura')
        ->call('confirmReassign')
        ->assertHasNoErrors();

    expect($evaluation->fresh()->assigned_to)->toBe($evalB->id);
});
