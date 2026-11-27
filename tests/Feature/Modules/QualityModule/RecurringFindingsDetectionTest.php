<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Intelligence\DetectRecurringFindingsAction;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationRedFlag;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\RedFlagCriteria;

function iq3Fixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_IQ3_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $teamA = Team::create(['name' => 'Team IQ3 A']);
    $teamB = Team::create(['name' => 'Team IQ3 B']);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));
    $teamA->update(['supervisor_id' => $supervisorA->id]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $empA = Employee::factory()->create(['team_id' => $teamA->id]);
    $empB = Employee::factory()->create(['team_id' => $teamB->id]);

    $criteria = Criteria::create(['code' => 'IQ3-CRIT-'.uniqid()]);
    $cv1 = CriteriaVersion::create(['criteria_id' => $criteria->id, 'version' => 1, 'criterio_text' => 'Validar identidad v1', 'puntaje' => 10, 'valid_from' => now()->toDateString()]);
    $cv2 = CriteriaVersion::create(['criteria_id' => $criteria->id, 'version' => 2, 'criterio_text' => 'Validar identidad v2', 'puntaje' => 10, 'valid_from' => now()->toDateString()]);

    $redFlag = RedFlagCriteria::create([
        'criterio_text' => 'Corte abrupto',
        'perdida' => 25,
        'impact_type' => FindingImpact::Penalty,
        'impact_value' => 25,
        'is_active' => true,
    ]);

    return compact('queue', 'teamA', 'teamB', 'supervisorA', 'admin', 'empA', 'empB', 'criteria', 'cv1', 'cv2', 'redFlag');
}

it('detecta recurrencia por criterio estable, red flag, agente, equipo y cola con denominador y scope', function () {
    ['queue' => $queue, 'teamA' => $teamA, 'supervisorA' => $supervisorA, 'admin' => $admin, 'empA' => $empA, 'empB' => $empB, 'criteria' => $criteria, 'cv1' => $cv1, 'cv2' => $cv2, 'redFlag' => $redFlag] = iq3Fixture();

    // 3 evaluaciones en Team A: 2 fallan criterio (cv1 y cv2 del mismo criteria_id), 1 cumple, 1 tiene red flag
    $e1 = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'score_final' => 65,
        'has_redflag' => true,
        'status' => EvaluationStatus::Completed,
    ]);
    EvaluationScore::create([
        'evaluation_id' => $e1->id,
        'criteria_version_id' => $cv1->id,
        'criterio_text' => 'Validar identidad v1',
        'respuesta' => 'no_cumple',
        'peso' => 10,
        'es_aplicable' => true,
        'puntaje_obtenido' => 0,
    ]);
    EvaluationRedFlag::create([
        'evaluation_id' => $e1->id,
        'red_flag_criteria_id' => $redFlag->id,
        'impact_type' => FindingImpact::Penalty,
        'impact_value' => 25,
        'penalty_applied' => 25,
    ]);

    $e2 = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'score_final' => 85,
        'status' => EvaluationStatus::Completed,
    ]);
    EvaluationScore::create([
        'evaluation_id' => $e2->id,
        'criteria_version_id' => $cv2->id,
        'criterio_text' => 'Validar identidad v2',
        'respuesta' => 'parcial',
        'peso' => 10,
        'es_aplicable' => true,
        'puntaje_obtenido' => 5,
    ]);

    $e3 = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'score_final' => 100,
        'status' => EvaluationStatus::Completed,
    ]);
    EvaluationScore::create([
        'evaluation_id' => $e3->id,
        'criteria_version_id' => $cv2->id,
        'criterio_text' => 'Validar identidad v2',
        'respuesta' => 'cumple',
        'peso' => 10,
        'es_aplicable' => true,
        'puntaje_obtenido' => 10,
    ]);

    // Evaluación en Team B (fuera de scope de supervisorA)
    $eB = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empB->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'score_final' => 50,
        'has_redflag' => true,
        'status' => EvaluationStatus::Completed,
    ]);
    EvaluationRedFlag::create([
        'evaluation_id' => $eB->id,
        'red_flag_criteria_id' => $redFlag->id,
        'impact_type' => FindingImpact::Penalty,
        'impact_value' => 25,
        'penalty_applied' => 25,
    ]);

    $context = new AnalyticalContextDTO(
        periodStart: now()->startOfMonth()->toDateString(),
        periodEnd: now()->toDateString(),
        baselineStart: now()->subMonth()->startOfMonth()->toDateString(),
        baselineEnd: now()->subMonth()->endOfMonth()->toDateString(),
        minSampleSize: 3,
        queueId: $queue->id,
    );

    $supResult = app(DetectRecurringFindingsAction::class)->execute($context, $supervisorA);

    expect($supResult['total_evaluations'])->toBe(3)
        ->and($supResult['by_criterion'])->toHaveCount(1)
        ->and($supResult['by_criterion']->first()->entityId)->toBe($criteria->id)
        ->and($supResult['by_criterion']->first()->occurrences)->toBe(2)
        ->and($supResult['by_criterion']->first()->denominator)->toBe(3)
        ->and($supResult['by_criterion']->first()->rate)->toBe(66.7)
        ->and($supResult['by_criterion']->first()->meetsMinSample)->toBeTrue()
        ->and($supResult['by_red_flag']->first()->occurrences)->toBe(1)
        ->and($supResult['by_red_flag']->first()->evidenceEvaluationIds)->not->toContain($eB->id)
        ->and($supResult['by_agent'])->toHaveCount(1)
        ->and($supResult['by_agent']->first()->entityId)->toBe($empA->id)
        ->and($supResult['by_agent']->first()->occurrences)->toBe(2)
        ->and($supResult['by_team'])->toHaveCount(1)
        ->and($supResult['by_team']->first()->entityId)->toBe($teamA->id);
});
