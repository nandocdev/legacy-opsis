<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Forms\CreateFormVersionAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\StoreEvaluationAction;
use App\Modules\QualityModule\DTOs\CreateEvaluationDTO;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;

function qualityFormFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_FORM_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create([
        'code' => 'QA-TEST-'.uniqid(),
        'name' => 'Formulario de prueba',
        'is_active' => true,
    ]);

    $version = FormVersion::create([
        'form_id' => $form->id,
        'version' => 1,
        'status' => 'draft',
        'min_score' => 60,
        'source' => 'test',
    ]);

    $section = FormSection::create([
        'form_version_id' => $version->id,
        'name' => 'General',
        'orden' => 1,
    ]);

    $criteria = Criteria::create(['code' => 'CRIT-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio de prueba',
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

    return [$queue, $form, $version, $criteriaVersion, $section];
}

it('publica una version y marca la anterior como obsoleta', function () {
    [, $form, $version] = qualityFormFixture();

    $publish = app(PublishFormVersionAction::class);

    $published = $publish->execute($version);

    expect($published->status->value)->toBe('published')
        ->and($published->published_at)->not->toBeNull();

    $next = app(CreateFormVersionAction::class)->execute($form->id, $published->id);
    $publish->execute($next);

    expect($version->fresh()->status->value)->toBe('obsolete')
        ->and($next->fresh()->status->value)->toBe('published');
});

it('no permite editar una version publicada', function () {
    [, , $version] = qualityFormFixture();

    $published = app(PublishFormVersionAction::class)->execute($version);

    $published->assertEditable();
})->throws(DomainException::class);

it('clona la estructura al crear una nueva version', function () {
    [, $form, $version] = qualityFormFixture();

    $published = app(PublishFormVersionAction::class)->execute($version);
    $next = app(CreateFormVersionAction::class)->execute($form->id, $published->id);

    expect($next->status->value)->toBe('draft')
        ->and($next->version)->toBe(2)
        ->and($next->sections)->toHaveCount(1)
        ->and($next->sections->first()->criteria)->toHaveCount(1)
        ->and($next->classifications)->toHaveCount(1)
        ->and($next->source)->toBe('clone');
});

it('congela la version del formulario y el texto del criterio en la evaluacion', function () {
    [$queue, , $version, $criteriaVersion] = qualityFormFixture();

    $formCriterion = FormCriterion::where('criteria_version_id', $criteriaVersion->id)->firstOrFail();
    $formCriterion->update(['comments_required' => true]);

    $published = app(PublishFormVersionAction::class)->execute($version);

    $user = User::factory()->create();
    $employee = Employee::factory()->create();

    $dto = new CreateEvaluationDTO(
        queue_id: $queue->id,
        employee_id: $employee->id,
        evaluator_id: $user->id,
        form_version_id: $published->id,
        scores: [
            [
                'criteria_version_id' => $criteriaVersion->id,
                'respuesta' => 'cumple',
                'comentario' => 'Evidencia suficiente',
            ],
        ],
    );

    $evaluation = app(StoreEvaluationAction::class)->execute($dto);

    expect($evaluation->form_version_id)->toBe($published->id)
        ->and($evaluation->classification)->toBe('Excelente')
        ->and($evaluation->score_final)->toBe(100);

    $this->assertDatabaseHas('quality_evaluation_scores', [
        'evaluation_id' => $evaluation->id,
        'criteria_version_id' => $criteriaVersion->id,
        'criterio_text' => 'Criterio de prueba',
        'comentario' => 'Evidencia suficiente',
    ]);
});

it('exige comentario cuando el criterio lo configura', function () {
    [$queue, , $version, $criteriaVersion] = qualityFormFixture();

    FormCriterion::where('criteria_version_id', $criteriaVersion->id)
        ->update(['comments_required' => true]);

    $published = app(PublishFormVersionAction::class)->execute($version);

    $dto = new CreateEvaluationDTO(
        queue_id: $queue->id,
        employee_id: Employee::factory()->create()->id,
        evaluator_id: User::factory()->create()->id,
        form_version_id: $published->id,
        scores: [
            ['criteria_version_id' => $criteriaVersion->id, 'respuesta' => 'cumple'],
        ],
    );

    app(StoreEvaluationAction::class)->execute($dto);
})->throws(InvalidArgumentException::class);
