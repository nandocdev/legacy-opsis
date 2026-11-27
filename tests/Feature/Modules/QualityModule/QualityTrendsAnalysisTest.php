<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Intelligence\AnalyzeQualityTrendsAction;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormVersion;

function iq2Fixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_IQ2_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $teamA = Team::create(['name' => 'Team IQ2 A']);
    $teamB = Team::create(['name' => 'Team IQ2 B']);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));
    $teamA->update(['supervisor_id' => $supervisorA->id]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $empA = Employee::factory()->create(['team_id' => $teamA->id]);
    $empB = Employee::factory()->create(['team_id' => $teamB->id]);

    $form = Form::create(['code' => 'QA-IQ2-'.uniqid(), 'name' => 'IQ2 Form', 'is_active' => true]);
    $v1 = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now(), 'source' => 'test']);
    $v2 = FormVersion::create(['form_id' => $form->id, 'version' => 2, 'status' => 'published', 'published_at' => now(), 'source' => 'test']);

    $criteria = Criteria::create(['code' => 'IQ2-CRIT-'.uniqid()]);
    $cv1 = CriteriaVersion::create(['criteria_id' => $criteria->id, 'version' => 1, 'criterio_text' => 'Saludo v1', 'puntaje' => 10, 'valid_from' => now()->toDateString()]);
    $cv2 = CriteriaVersion::create(['criteria_id' => $criteria->id, 'version' => 2, 'criterio_text' => 'Saludo v2', 'puntaje' => 10, 'valid_from' => now()->toDateString()]);

    return compact('queue', 'teamA', 'teamB', 'supervisorA', 'admin', 'empA', 'empB', 'v1', 'v2', 'criteria', 'cv1', 'cv2');
}

it('calcula tendencias comparables globales, por cola, equipo y criterio estable y evita falsas tendencias', function () {
    ['queue' => $queue, 'teamA' => $teamA, 'teamB' => $teamB, 'supervisorA' => $supervisorA, 'admin' => $admin, 'empA' => $empA, 'empB' => $empB, 'v1' => $v1, 'criteria' => $criteria, 'cv1' => $cv1, 'cv2' => $cv2] = iq2Fixture();

    // Baseline Team A: 3 evaluaciones a 90 (cv1 cumple)
    // Current Team A: 3 evaluaciones a 75 (cv2 no cumple) -> declining (-15.0)
    foreach (range(1, 3) as $i) {
        $baseEval = Evaluation::create([
            'queue_id' => $queue->id,
            'form_version_id' => $v1->id,
            'employee_id' => $empA->id,
            'evaluator_id' => $admin->id,
            'evaluation_purpose' => EvaluationPurpose::Operational,
            'dteval' => now()->subDays(10)->toDateString(),
            'score_final' => 90,
            'status' => EvaluationStatus::Completed,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $baseEval->id,
            'criteria_version_id' => $cv1->id,
            'criterio_text' => 'Saludo v1',
            'respuesta' => 'cumple',
            'peso' => 10,
            'es_aplicable' => true,
            'puntaje_obtenido' => 10,
        ]);

        $curEval = Evaluation::create([
            'queue_id' => $queue->id,
            'form_version_id' => $v1->id,
            'employee_id' => $empA->id,
            'evaluator_id' => $admin->id,
            'evaluation_purpose' => EvaluationPurpose::Operational,
            'dteval' => now()->toDateString(),
            'score_final' => 75,
            'status' => EvaluationStatus::Completed,
        ]);
        EvaluationScore::create([
            'evaluation_id' => $curEval->id,
            'criteria_version_id' => $cv2->id,
            'criterio_text' => 'Saludo v2',
            'respuesta' => 'no_cumple',
            'peso' => 10,
            'es_aplicable' => true,
            'puntaje_obtenido' => 0,
        ]);
    }

    // Team B con solo 1 evaluación en current (muestra insuficiente + fuera de scope para supervisorA)
    Evaluation::create([
        'queue_id' => $queue->id,
        'form_version_id' => $v1->id,
        'employee_id' => $empB->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'score_final' => 40,
        'status' => EvaluationStatus::Completed,
    ]);

    $context = new AnalyticalContextDTO(
        periodStart: now()->subDays(2)->toDateString(),
        periodEnd: now()->toDateString(),
        baselineStart: now()->subDays(12)->toDateString(),
        baselineEnd: now()->subDays(8)->toDateString(),
        minSampleSize: 3,
        queueId: $queue->id,
    );

    $action = app(AnalyzeQualityTrendsAction::class);

    // Supervisor A solo ve Team A
    $supResult = $action->execute($context, $supervisorA);

    expect($supResult['overall']->isComparable)->toBeTrue()
        ->and($supResult['overall']->currentAverage)->toBe(75.0)
        ->and($supResult['overall']->baselineAverage)->toBe(90.0)
        ->and($supResult['overall']->delta)->toBe(-15.0)
        ->and($supResult['overall']->direction)->toBe('declining')
        ->and($supResult['by_team'])->toHaveCount(1)
        ->and($supResult['by_team']->first()->entityId)->toBe($teamA->id);

    $critTrend = $supResult['by_criterion']->firstWhere('entityId', $criteria->id);
    expect($critTrend)->not->toBeNull()
        ->and($critTrend->baselineAverage)->toBe(100.0)
        ->and($critTrend->currentAverage)->toBe(0.0)
        ->and($critTrend->direction)->toBe('declining');

    // Admin ve Team B como inconcluso (sin delta)
    $adminResult = $action->execute($context, $admin);
    $teamBTrend = $adminResult['by_team']->firstWhere('entityId', $teamB->id);
    expect($teamBTrend->isComparable)->toBeFalse()
        ->and($teamBTrend->delta)->toBeNull()
        ->and($teamBTrend->direction)->toBe('inconclusive');
});

it('clasifica variaciones menores al umbral como estables y bloquea comparacion con formularios incompatibles', function () {
    ['queue' => $queue, 'admin' => $admin, 'empA' => $empA, 'v1' => $v1, 'v2' => $v2] = iq2Fixture();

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
            'score_final' => 81,
            'status' => EvaluationStatus::Completed,
        ]);
    }

    $context = new AnalyticalContextDTO(
        periodStart: now()->subDays(2)->toDateString(),
        periodEnd: now()->toDateString(),
        baselineStart: now()->subDays(12)->toDateString(),
        baselineEnd: now()->subDays(8)->toDateString(),
        minSampleSize: 3,
        queueId: $queue->id,
    );

    $stable = app(AnalyzeQualityTrendsAction::class)->execute($context, $admin);
    expect($stable['overall']->delta)->toBe(1.0)
        ->and($stable['overall']->direction)->toBe('stable');

    // Agregar v2 en current -> incompatible
    Evaluation::create([
        'queue_id' => $queue->id,
        'form_version_id' => $v2->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'score_final' => 95,
        'status' => EvaluationStatus::Completed,
    ]);

    $incompatible = app(AnalyzeQualityTrendsAction::class)->execute($context, $admin);
    expect($incompatible['overall']->isComparable)->toBeFalse()
        ->and($incompatible['overall']->delta)->toBeNull()
        ->and($incompatible['overall']->direction)->toBe('inconclusive');
});
