<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Evaluations\BuildEvaluationResultAction;
use App\Modules\QualityModule\Actions\Evaluations\FinalizeEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\ReopenEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\SaveEvaluationDraftAction;
use App\Modules\QualityModule\Actions\Forms\CreateFormVersionAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleCallRecordsAction;
use App\Modules\QualityModule\Actions\Interactions\StartEvaluationAction;
use App\Modules\QualityModule\Livewire\QueueQualityConfig;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Livewire\Livewire;

function lifecycleFormFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_LIFECYCLE_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create([
        'code' => 'QA-LIFECYCLE-'.uniqid(),
        'name' => 'Lifecycle Form',
        'is_active' => true,
    ]);

    $version = FormVersion::create([
        'form_id' => $form->id,
        'version' => 1,
        'status' => 'draft',
        'min_score' => 60,
        'partial_credit_percentage' => 25,
        'source' => 'test',
    ]);

    $section = FormSection::create([
        'form_version_id' => $version->id,
        'name' => 'General',
        'orden' => 1,
        'weight' => 1,
    ]);

    $criteria = collect(['A', 'B'])->map(function (string $suffix) use ($section) {
        $criterion = Criteria::create(['code' => 'LIFE-'.$suffix.'-'.uniqid()]);

        $criteriaVersion = CriteriaVersion::create([
            'criteria_id' => $criterion->id,
            'version' => 1,
            'criterio_text' => "Criterio {$suffix}",
            'puntaje' => 10,
            'valid_from' => now()->toDateString(),
        ]);

        FormCriterion::create([
            'form_section_id' => $section->id,
            'criteria_version_id' => $criteriaVersion->id,
            'orden' => $suffix === 'A' ? 1 : 2,
            'weight' => 10,
        ]);

        return $criteriaVersion;
    });

    FormClassification::create([
        'form_version_id' => $version->id,
        'label' => 'Bajo',
        'min_score' => 0,
        'max_score' => 79,
        'color' => 'amber',
    ]);

    FormClassification::create([
        'form_version_id' => $version->id,
        'label' => 'Alto',
        'min_score' => 80,
        'max_score' => 100,
        'color' => 'green',
    ]);

    $published = app(PublishFormVersionAction::class)->execute($version);

    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $employee = Employee::factory()->create();

    $callOne = CallRecord::create([
        'cisco_call_id' => 'lifecycle-1-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0701',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employee->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    QueueConfiguration::create([
        'queue_id' => $queue->id,
        'form_version_id' => $published->id,
        'is_active' => true,
    ]);

    return compact(
        'queue',
        'form',
        'version',
        'published',
        'section',
        'criteria',
        'evaluator',
        'employee',
        'callOne',
    );
}

it('permite continuar una evaluacion V1 despues de publicar V2', function () {
    $fixture = lifecycleFormFixture();

    $evaluationV1 = app(StartEvaluationAction::class)->execute($fixture['callOne']->id, $fixture['evaluator']->id);

    expect($evaluationV1->form_version_id)->toBe($fixture['published']->id);

    $answers = [
        $fixture['criteria'][0]->id => ['respuesta' => 'parcial'],
        $fixture['criteria'][1]->id => ['respuesta' => 'cumple'],
    ];

    app(SaveEvaluationDraftAction::class)->execute($evaluationV1, $answers);

    expect($evaluationV1->fresh()->score_final)->toBe(63);

    $versionTwo = app(CreateFormVersionAction::class)->execute(
        $fixture['form']->id,
        $fixture['published']->id,
        ['min_score' => 90, 'partial_credit_percentage' => 50],
    );

    $versionTwo->sections()->firstOrFail()->update(['weight' => 3]);
    $versionTwo->classifications()->where('label', 'Bajo')->update(['max_score' => 74]);
    $versionTwo->classifications()->where('label', 'Alto')->update(['min_score' => 75]);

    app(PublishFormVersionAction::class)->execute(
        $versionTwo,
        null,
        reassignQueueConfigurations: true,
    );

    expect($fixture['published']->fresh()->status->value)->toBe('obsolete')
        ->and($versionTwo->fresh()->status->value)->toBe('published')
        ->and(QueueConfiguration::where('queue_id', $fixture['queue']->id)->value('form_version_id'))
        ->toBe($versionTwo->id);

    // La evaluación V1 sigue siendo editable y conserva su versión y reglas.
    app(SaveEvaluationDraftAction::class)->execute($evaluationV1->fresh(), $answers);
    app(FinalizeEvaluationAction::class)->execute($evaluationV1->fresh(), $answers);

    $evaluationV1->refresh();

    expect($evaluationV1->form_version_id)->toBe($fixture['published']->id)
        ->and($evaluationV1->score_final)->toBe(63)
        ->and($evaluationV1->classification)->toBe('Bajo');

    $resultV1 = app(BuildEvaluationResultAction::class)->execute($evaluationV1);

    expect($resultV1['min_score'])->toBe(60)
        ->and($resultV1['passed'])->toBeTrue()
        ->and($resultV1['partial_credit_percentage'])->toBe(25);

    $callTwo = CallRecord::create([
        'cisco_call_id' => 'lifecycle-2-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $fixture['queue']->id,
        'phone_number' => '555-0702',
        'ivr_started_at' => now()->subMinutes(8),
        'ivr_ended_at' => now()->subMinutes(3),
        'employee_id' => $fixture['employee']->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(3),
    ]);

    $eligible = app(FindEligibleCallRecordsAction::class)->execute(['queue_id' => $fixture['queue']->id]);
    expect(collect($eligible->items())->pluck('id'))->toContain($callTwo->id);

    $evaluationV2 = app(StartEvaluationAction::class)->execute($callTwo->id, $fixture['evaluator']->id);

    expect($evaluationV2->form_version_id)->toBe($versionTwo->id);

    app(SaveEvaluationDraftAction::class)->execute($evaluationV2, $answers);
    app(FinalizeEvaluationAction::class)->execute($evaluationV2->fresh(), $answers);

    $evaluationV2->refresh();
    $resultV2 = app(BuildEvaluationResultAction::class)->execute($evaluationV2);

    expect($evaluationV2->form_version_id)->toBe($versionTwo->id)
        ->and($evaluationV2->score_final)->toBe(75)
        ->and($evaluationV2->classification)->toBe('Alto')
        ->and($resultV2['min_score'])->toBe(90)
        ->and($resultV2['passed'])->toBeFalse()
        ->and($resultV2['partial_credit_percentage'])->toBe(50);
});

it('mantiene reproducible una evaluacion V1 reabierta despues de publicar V2', function () {
    $fixture = lifecycleFormFixture();

    $evaluation = app(StartEvaluationAction::class)->execute($fixture['callOne']->id, $fixture['evaluator']->id);

    $answers = [
        $fixture['criteria'][0]->id => ['respuesta' => 'parcial'],
        $fixture['criteria'][1]->id => ['respuesta' => 'cumple'],
    ];

    app(FinalizeEvaluationAction::class)->execute($evaluation, $answers);

    $versionTwo = app(CreateFormVersionAction::class)->execute(
        $fixture['form']->id,
        $fixture['published']->id,
        ['min_score' => 90, 'partial_credit_percentage' => 50],
    );

    app(PublishFormVersionAction::class)->execute($versionTwo);

    app(ReopenEvaluationAction::class)->execute($evaluation->fresh(), $fixture['evaluator']->id);
    app(FinalizeEvaluationAction::class)->execute($evaluation->fresh(), $answers);

    expect($evaluation->fresh()->form_version_id)->toBe($fixture['published']->id)
        ->and($evaluation->fresh()->score_final)->toBe(63)
        ->and($evaluation->fresh()->classification)->toBe('Bajo');
});

it('aplica el peso de seccion configurado en la version', function () {
    $fixture = lifecycleFormFixture();

    $secondCriteria = Criteria::create(['code' => 'LIFE-SEC-'.uniqid()]);
    $secondVersion = CriteriaVersion::create([
        'criteria_id' => $secondCriteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio secundario',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);

    // La versión publicada no se modifica: se prepara V2 con una sección ponderada.
    $newVersion = app(CreateFormVersionAction::class)->execute(
        $fixture['form']->id,
        $fixture['published']->id,
    );

    $newVersion->sections()->where('name', 'General')->update(['weight' => 1]);

    $newSection = FormSection::create([
        'form_version_id' => $newVersion->id,
        'name' => 'Secundaria',
        'orden' => 2,
        'weight' => 3,
    ]);

    FormCriterion::create([
        'form_section_id' => $newSection->id,
        'criteria_version_id' => $secondVersion->id,
        'orden' => 1,
        'weight' => 10,
    ]);

    app(PublishFormVersionAction::class)->execute($newVersion);

    QueueConfiguration::where('queue_id', $fixture['queue']->id)->update([
        'form_version_id' => $newVersion->id,
    ]);

    $call = CallRecord::create([
        'cisco_call_id' => 'lifecycle-section-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $fixture['queue']->id,
        'phone_number' => '555-0703',
        'ivr_started_at' => now()->subMinutes(7),
        'ivr_ended_at' => now()->subMinutes(2),
        'employee_id' => $fixture['employee']->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(2),
    ]);

    $evaluation = app(StartEvaluationAction::class)->execute($call->id, $fixture['evaluator']->id);

    app(SaveEvaluationDraftAction::class)->execute($evaluation, [
        $fixture['criteria'][0]->id => ['respuesta' => 'cumple'],
        $secondVersion->id => ['respuesta' => 'no_cumple'],
    ]);

    expect($evaluation->fresh()->score_final)->toBe(25);

    expect($fixture['section']->fresh()->effectiveWeight())->toBe(1)
        ->and($newSection->fresh()->effectiveWeight())->toBe(3);
});

it('advierte una configuracion de cola que apunta a una version obsoleta', function () {
    $fixture = lifecycleFormFixture();

    $versionTwo = app(CreateFormVersionAction::class)->execute(
        $fixture['form']->id,
        $fixture['published']->id,
    );

    // Publicación sin reasignación: simula una configuración legacy pendiente.
    app(PublishFormVersionAction::class)->execute($versionTwo);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    Livewire::actingAs($admin)
        ->test(QueueQualityConfig::class)
        ->call('selectQueue', $fixture['queue']->id)
        ->assertSee('ya no está publicada');
});
