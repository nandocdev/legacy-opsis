<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\StoreEvaluationAction;
use App\Modules\QualityModule\DTOs\CreateEvaluationDTO;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Events\EvaluationCreated;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Role;

it('creates an evaluation and dispatches event', function () {
    Event::fake();

    Role::firstOrCreate(['name' => 'admin']);
    $user = User::factory()->create();
    $employee = Employee::factory()->create();

    $queue = CallQueue::create([
        'name' => 'Test Queue',
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $criteria = Criteria::create(['code' => 'C01']);
    $version = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Test',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);

    $dto = new CreateEvaluationDTO(
        queue_id: $queue->id,
        employee_id: $employee->id,
        evaluator_id: $user->id,
        dtcall: now()->toDateString(),
        tmcall: now()->toTimeString(),
        dteval: now()->toDateString(),
        tmeval: now()->toTimeString(),
        scores: [
            ['criteria_version_id' => $version->id, 'puntaje' => 10],
        ],
        red_flags: [],
        callobs: 'Everything was good'
    );

    $action = app(StoreEvaluationAction::class);
    $evaluation = $action->execute($dto);

    expect($evaluation)
        ->toBeInstanceOf(Evaluation::class)
        ->score->toBe(100)
        ->score_base->toBe(100)
        ->score_final->toBe(100)
        ->max_score_applicable->toBe(10)
        ->has_redflag->toBeFalse()
        ->callobs->toBe('Everything was good');

    $this->assertDatabaseHas('quality_evaluations', [
        'id' => $evaluation->id,
        'score' => 100,
        'score_base' => 100,
        'score_final' => 100,
        'max_score_applicable' => 10,
    ]);

    $this->assertDatabaseHas('quality_evaluation_scores', [
        'evaluation_id' => $evaluation->id,
        'respuesta' => 'cumple',
        'peso' => 10,
        'es_aplicable' => true,
        'puntaje_obtenido' => 10,
    ]);

    $conn = DB::connection();
    $rm = new ReflectionClass($conn);
    $prop = $rm->getProperty('transactionsManager');
    $prop->setAccessible(true);
    $tm = $prop->getValue($conn);
    $rtm = new ReflectionClass($tm);
    $ct = $rtm->getProperty('committedTransactions');
    $ct->setAccessible(true);
    foreach ($ct->getValue($tm) as $tx) {
        $tx->executeCallbacks();
    }

    Event::assertDispatched(EvaluationCreated::class);
});

it('aplica parcial y no aplica en el score persistido', function () {
    Event::fake();

    [$user, $employee, $queue, $versionA] = qualityEvaluationFixture();

    $criteriaB = Criteria::create(['code' => 'FIX-B-'.uniqid()]);
    $versionB = CriteriaVersion::create([
        'criteria_id' => $criteriaB->id,
        'version' => 1,
        'criterio_text' => 'Fixture B',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);

    $dto = new CreateEvaluationDTO(
        queue_id: $queue->id,
        employee_id: $employee->id,
        evaluator_id: $user->id,
        scores: [
            ['criteria_version_id' => $versionA->id, 'respuesta' => 'parcial'],
            ['criteria_version_id' => $versionB->id, 'respuesta' => 'no_aplica'],
        ],
    );

    $evaluation = app(StoreEvaluationAction::class)->execute($dto);

    expect($evaluation->score_base)->toBe(50)
        ->and($evaluation->max_score_applicable)->toBe(10);
});

it('resta la penalizacion del hallazgo y congela el snapshot', function () {
    Event::fake();

    [$user, $employee, $queue, $version] = qualityEvaluationFixture();

    $redFlag = RedFlagCriteria::create([
        'criterio_text' => 'Falta critica',
        'perdida' => 20,
        'impact_type' => FindingImpact::Penalty->value,
        'impact_value' => 20,
    ]);

    $dto = new CreateEvaluationDTO(
        queue_id: $queue->id,
        employee_id: $employee->id,
        evaluator_id: $user->id,
        scores: [
            ['criteria_version_id' => $version->id, 'respuesta' => 'cumple'],
        ],
        red_flags: [
            ['red_flag_criteria_id' => $redFlag->id],
        ],
    );

    $evaluation = app(StoreEvaluationAction::class)->execute($dto);

    expect($evaluation->score_base)->toBe(100)
        ->and($evaluation->score_final)->toBe(80)
        ->and($evaluation->score)->toBe(80);

    $this->assertDatabaseHas('quality_evaluation_red_flags', [
        'evaluation_id' => $evaluation->id,
        'impact_type' => 'penalty',
        'impact_value' => 20,
        'penalty_applied' => 20,
    ]);
});

function qualityEvaluationFixture(): array
{
    $user = User::factory()->create();
    $employee = Employee::factory()->create();
    $queue = CallQueue::create(['name' => 'Fixture', 'is_active' => true, 'is_quality_evaluable' => true]);

    $criteria = Criteria::create(['code' => 'FIX-'.uniqid()]);
    $version = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Fixture',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);

    return [$user, $employee, $queue, $version];
}
