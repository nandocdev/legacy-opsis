<?php

declare(strict_types=1);

use App\Modules\QualityModule\Actions\Forms\DeleteFormClassificationAction;
use App\Modules\QualityModule\Actions\Forms\DetermineClassificationAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Forms\SaveFormClassificationAction;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;

function classificationFixture(): array
{
    $form = Form::create([
        'code' => 'QA-CLASS-'.uniqid(),
        'name' => 'Classification Form',
        'is_active' => true,
    ]);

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

    $criteria = Criteria::create(['code' => 'CLASS-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio de clasificación',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);

    FormCriterion::create([
        'form_section_id' => $section->id,
        'criteria_version_id' => $criteriaVersion->id,
        'orden' => 1,
        'weight' => 10,
    ]);

    return compact('form', 'version', 'section', 'criteriaVersion');
}

it('administra clasificaciones y valida solapamientos', function () {
    ['version' => $version] = classificationFixture();

    $save = app(SaveFormClassificationAction::class);

    $low = $save->execute($version, [
        'label' => 'Bajo',
        'min_score' => 0,
        'max_score' => 59,
        'color' => 'amber',
    ]);

    $high = $save->execute($version, [
        'label' => 'Alto',
        'min_score' => 60,
        'max_score' => 100,
        'color' => 'green',
    ]);

    expect($version->classifications()->count())->toBe(2)
        ->and(app(DetermineClassificationAction::class)->execute($version->classifications, 59)?->label)->toBe('Bajo')
        ->and(app(DetermineClassificationAction::class)->execute($version->classifications, 60)?->label)->toBe('Alto');

    $save->execute($version, [
        'label' => 'Bajo',
        'min_score' => 0,
        'max_score' => 50,
        'color' => 'amber',
    ], $low);

    expect($low->fresh()->max_score)->toBe(50);

    expect(fn () => $save->execute($version, [
        'label' => 'Medio',
        'min_score' => 50,
        'max_score' => 70,
        'color' => 'blue',
    ]))->toThrow(InvalidArgumentException::class);

    app(DeleteFormClassificationAction::class)->execute($version, $high);

    expect(FormClassification::find($high->id))->toBeNull();
});

it('bloquea publicar con clasificaciones solapadas', function () {
    ['version' => $version] = classificationFixture();

    FormClassification::create([
        'form_version_id' => $version->id,
        'label' => 'Bajo',
        'min_score' => 0,
        'max_score' => 60,
        'color' => 'amber',
    ]);
    FormClassification::create([
        'form_version_id' => $version->id,
        'label' => 'Alto',
        'min_score' => 60,
        'max_score' => 100,
        'color' => 'green',
    ]);

    app(PublishFormVersionAction::class)->execute($version);
})->throws(InvalidArgumentException::class);

it('impide editar clasificaciones de una version publicada', function () {
    ['version' => $version] = classificationFixture();

    $classification = app(SaveFormClassificationAction::class)->execute($version, [
        'label' => 'Único',
        'min_score' => 0,
        'max_score' => 100,
        'color' => 'slate',
    ]);

    $published = app(PublishFormVersionAction::class)->execute($version);

    expect(fn () => app(SaveFormClassificationAction::class)->execute($published, [
        'label' => 'Cambio',
        'min_score' => 0,
        'max_score' => 100,
        'color' => 'red',
    ], $classification))->toThrow(DomainException::class);

    expect(fn () => app(DeleteFormClassificationAction::class)->execute($published, $classification))
        ->toThrow(DomainException::class);
});
