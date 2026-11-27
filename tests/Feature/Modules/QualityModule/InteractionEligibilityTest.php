<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Evaluations\FinalizeEvaluationAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Interactions\CheckInteractionEligibilityAction;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleCallRecordsAction;
use App\Modules\QualityModule\Actions\Interactions\StartEvaluationAction;
use App\Modules\QualityModule\Enums\InteractionEligibility;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;

function eligibilityFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_ELIG_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create(['code' => 'QA-ELIG-'.uniqid(), 'name' => 'Elig Form', 'is_active' => true]);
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
    $criteria = Criteria::create(['code' => 'ELIG-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio',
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
        'is_active' => true,
    ]);

    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $employee = Employee::factory()->create();

    return compact('queue', 'published', 'evaluator', 'employee', 'criteriaVersion');
}

function makeClosedCall(int $queueId, int $employeeId, array $overrides = []): CallRecord
{
    return CallRecord::create(array_merge([
        'cisco_call_id' => 'elig-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queueId,
        'phone_number' => '555-0101',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employeeId,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ], $overrides));
}

it('clasifica elegible solo llamada cerrada con config vigente', function () {
    ['queue' => $queue, 'evaluator' => $evaluator, 'employee' => $employee] = eligibilityFixture();
    $call = makeClosedCall($queue->id, $employee->id);

    $result = app(CheckInteractionEligibilityAction::class)->execute($call->id);

    expect($result->eligibility)->toBe(InteractionEligibility::Eligible);
});

it('rechaza llamada abierta sin closed_at', function () {
    ['queue' => $queue, 'employee' => $employee] = eligibilityFixture();
    $call = makeClosedCall($queue->id, $employee->id, ['status' => 'open', 'closed_at' => null]);

    $result = app(CheckInteractionEligibilityAction::class)->execute($call->id);

    expect($result->eligibility)->toBe(InteractionEligibility::NotEligible);
});

it('excluye por exclusions estructuradas de sampling target', function () {
    ['queue' => $queue, 'evaluator' => $evaluator, 'employee' => $employee] = eligibilityFixture();
    $call = makeClosedCall($queue->id, $employee->id);

    SamplingTarget::create([
        'queue_id' => $queue->id,
        'period_type' => 'monthly',
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'target_total' => 5,
        'strategy' => 'manual',
        'exclusions' => ['employee_ids' => [$employee->id]],
        'is_active' => true,
    ]);

    $result = app(CheckInteractionEligibilityAction::class)->execute($call->id);

    expect($result->eligibility)->toBe(InteractionEligibility::Excluded);
});

it('distingue en proceso y evaluado', function () {
    ['queue' => $queue, 'evaluator' => $evaluator, 'employee' => $employee, 'criteriaVersion' => $criteriaVersion] = eligibilityFixture();
    $call = makeClosedCall($queue->id, $employee->id);

    $evaluation = app(StartEvaluationAction::class)->execute($call->id, $evaluator->id);

    $inProgress = app(CheckInteractionEligibilityAction::class)->execute($call->id);

    expect($inProgress->eligibility)->toBe(InteractionEligibility::InProgress)
        ->and($inProgress->evaluationId)->toBe($evaluation->id);

    app(FinalizeEvaluationAction::class)->execute($evaluation, [
        $criteriaVersion->id => ['respuesta' => 'cumple', 'comentario' => 'OK'],
    ]);

    $evaluated = app(CheckInteractionEligibilityAction::class)->execute($call->id);

    expect($evaluated->eligibility)->toBe(InteractionEligibility::Evaluated);
});

it('find eligible filtra cerradas y excluidas', function () {
    ['queue' => $queue, 'employee' => $employee] = eligibilityFixture();
    $closed = makeClosedCall($queue->id, $employee->id, ['phone_number' => '555-0001']);
    $open = makeClosedCall($queue->id, $employee->id, [
        'phone_number' => '555-0002',
        'status' => 'open',
        'closed_at' => null,
    ]);

    $eligible = app(FindEligibleCallRecordsAction::class)->execute(['queue_id' => $queue->id]);

    expect(collect($eligible->items())->pluck('id'))->toContain($closed->id)
        ->and(collect($eligible->items())->pluck('id'))->not->toContain($open->id);
});

it('start evaluation revalida elegibilidad en servidor', function () {
    ['queue' => $queue, 'evaluator' => $evaluator, 'employee' => $employee] = eligibilityFixture();
    $open = makeClosedCall($queue->id, $employee->id, ['status' => 'open', 'closed_at' => null]);

    expect(fn () => app(StartEvaluationAction::class)->execute($open->id, $evaluator->id))
        ->toThrow(InvalidArgumentException::class);
});
