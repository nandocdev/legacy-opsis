<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Intelligence\BuildAnalyticalBaseQueryAction;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormVersion;

function iqFoundationFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_IQ1_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $teamA = Team::create(['name' => 'Team IQ A']);
    $teamB = Team::create(['name' => 'Team IQ B']);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));
    $teamA->update(['supervisor_id' => $supervisorA->id]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $empA = Employee::factory()->create(['team_id' => $teamA->id]);
    $empB = Employee::factory()->create(['team_id' => $teamB->id]);

    $form = Form::create(['code' => 'QA-IQ-'.uniqid(), 'name' => 'IQ Form', 'is_active' => true]);
    $v1 = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now(), 'source' => 'test']);
    $v2 = FormVersion::create(['form_id' => $form->id, 'version' => 2, 'status' => 'published', 'published_at' => now(), 'source' => 'test']);

    return compact('queue', 'teamA', 'teamB', 'supervisorA', 'admin', 'empA', 'empB', 'v1', 'v2');
}

it('excluye evaluaciones anuladas, eliminadas, en progreso, pendientes y calibraciones y respeta scope', function () {
    ['queue' => $queue, 'supervisorA' => $supervisorA, 'admin' => $admin, 'empA' => $empA, 'empB' => $empB, 'v1' => $v1] = iqFoundationFixture();

    // Válida Team A
    Evaluation::create([
        'queue_id' => $queue->id,
        'form_version_id' => $v1->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score_final' => 90,
        'status' => EvaluationStatus::Completed,
    ]);

    // Válida Team B (fuera de scope para supervisorA)
    Evaluation::create([
        'queue_id' => $queue->id,
        'form_version_id' => $v1->id,
        'employee_id' => $empB->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score_final' => 60,
        'status' => EvaluationStatus::Completed,
    ]);

    // En progreso, pendiente, calibración y soft-deleted en Team A
    Evaluation::create([
        'queue_id' => $queue->id,
        'form_version_id' => $v1->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'status' => EvaluationStatus::InProgress,
    ]);

    Evaluation::create([
        'queue_id' => $queue->id,
        'form_version_id' => $v1->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Calibration,
        'dteval' => now()->toDateString(),
        'score_final' => 50,
        'status' => EvaluationStatus::Completed,
    ]);

    $voided = Evaluation::create([
        'queue_id' => $queue->id,
        'form_version_id' => $v1->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'score_final' => 40,
        'status' => EvaluationStatus::Completed,
    ]);
    $voided->delete();

    $context = AnalyticalContextDTO::fromFilters([
        'date_from' => now()->startOfMonth()->toDateString(),
        'date_to' => now()->toDateString(),
        'queue_id' => $queue->id,
    ]);

    $baseAction = app(BuildAnalyticalBaseQueryAction::class);

    expect($baseAction->execute($context, $context->periodStart, $context->periodEnd, $supervisorA)->count())->toBe(1)
        ->and($baseAction->execute($context, $context->periodStart, $context->periodEnd, $admin)->count())->toBe(2);
});

it('evalua comparabilidad por tamano minimo de muestra y compatibilidad de formularios', function () {
    ['queue' => $queue, 'admin' => $admin, 'empA' => $empA, 'v1' => $v1, 'v2' => $v2] = iqFoundationFixture();

    $baseAction = app(BuildAnalyticalBaseQueryAction::class);

    // Crear 3 evaluaciones en baseline con v1 y 3 en current con v1
    foreach (range(1, 3) as $i) {
        Evaluation::create([
            'queue_id' => $queue->id,
            'form_version_id' => $v1->id,
            'employee_id' => $empA->id,
            'evaluator_id' => $admin->id,
            'evaluation_purpose' => EvaluationPurpose::Operational,
            'dteval' => now()->subDays(10)->toDateString(),
            'score_final' => 80,
            'status' => EvaluationStatus::Completed,
        ]);

        Evaluation::create([
            'queue_id' => $queue->id,
            'form_version_id' => $v1->id,
            'employee_id' => $empA->id,
            'evaluator_id' => $admin->id,
            'evaluation_purpose' => EvaluationPurpose::Operational,
            'dteval' => now()->toDateString(),
            'score_final' => 85,
            'status' => EvaluationStatus::Completed,
        ]);
    }

    $comparableCtx = new AnalyticalContextDTO(
        periodStart: now()->subDays(2)->toDateString(),
        periodEnd: now()->toDateString(),
        baselineStart: now()->subDays(12)->toDateString(),
        baselineEnd: now()->subDays(8)->toDateString(),
        minSampleSize: 3,
        queueId: $queue->id,
    );

    $ok = $baseAction->assessComparability($comparableCtx, $admin);
    expect($ok->isComparable)->toBeTrue()
        ->and($ok->formsCompatible)->toBeTrue()
        ->and($ok->limitations)->toBeEmpty();

    // Muestra insuficiente si minSampleSize = 5
    $insufficientCtx = new AnalyticalContextDTO(
        periodStart: now()->subDays(2)->toDateString(),
        periodEnd: now()->toDateString(),
        baselineStart: now()->subDays(12)->toDateString(),
        baselineEnd: now()->subDays(8)->toDateString(),
        minSampleSize: 5,
        queueId: $queue->id,
    );

    $lowSample = $baseAction->assessComparability($insufficientCtx, $admin);
    expect($lowSample->isComparable)->toBeFalse()
        ->and($lowSample->limitations)->toContain('insufficient_current_sample', 'insufficient_baseline_sample');

    // Agregar evaluación con v2 en current -> formularios incompatibles
    Evaluation::create([
        'queue_id' => $queue->id,
        'form_version_id' => $v2->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'score_final' => 90,
        'status' => EvaluationStatus::Completed,
    ]);

    $incompatible = $baseAction->assessComparability($comparableCtx, $admin);
    expect($incompatible->isComparable)->toBeFalse()
        ->and($incompatible->formsCompatible)->toBeFalse()
        ->and($incompatible->limitations)->toContain('incompatible_form_versions');
});
