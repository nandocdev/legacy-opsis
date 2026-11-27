<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Actions\Forms\CreateFormAction;
use App\Modules\QualityModule\Actions\Forms\CreateFormVersionAction;
use App\Modules\QualityModule\Livewire\FormBuilder;
use App\Modules\QualityModule\Livewire\FormForm;
use App\Modules\QualityModule\Livewire\RedFlagIndex;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use Livewire\Livewire;

function qualityAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('admin', 'web'));

    return $user;
}

it('permite administrar formularios y hallazgos con permisos', function () {
    $admin = qualityAdmin();

    $this->actingAs($admin)->get(route('quality.forms.index'))->assertOk();
    $this->actingAs($admin)->get(route('quality.forms.create'))->assertOk();
    $this->actingAs($admin)->get(route('quality.red-flags.index'))->assertOk();
});

it('niega el acceso a formularios sin permiso', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('quality.forms.index'))->assertForbidden();
});

it('crea un formulario con su primera version desde livewire', function () {
    $admin = qualityAdmin();

    Livewire::actingAs($admin)
        ->test(FormForm::class)
        ->set('form.name', 'Formulario Livewire')
        ->set('form.code', 'QA-LW-'.uniqid())
        ->call('submit')
        ->assertHasNoErrors();

    $form = Form::where('name', 'Formulario Livewire')->firstOrFail();

    expect($form->versions)->toHaveCount(1)
        ->and($form->versions->first()->status->value)->toBe('draft');
});

it('construye y publica una version desde el builder', function () {
    $admin = qualityAdmin();

    $form = app(CreateFormAction::class)->execute(['code' => 'QA-BUILD-'.uniqid(), 'name' => 'Builder']);
    $version = app(CreateFormVersionAction::class)->execute($form->id);

    $criteria = Criteria::create(['code' => 'BUILD-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio builder',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);

    $component = Livewire::actingAs($admin)
        ->test(FormBuilder::class, ['form' => $form, 'version' => $version->id])
        ->set('sectionName', 'General')
        ->call('addSection');

    $sectionId = $version->fresh()->sections()->firstOrFail()->id;

    $component
        ->set('newSectionId', $sectionId)
        ->set('newCriteriaVersionId', $criteriaVersion->id)
        ->call('addCriterion')
        ->call('publish')
        ->assertHasNoErrors();

    expect($version->fresh()->status->value)->toBe('published')
        ->and($version->fresh()->sections->first()->criteria)->toHaveCount(1);
});

it('configura scoring secciones y clasificaciones desde el builder', function () {
    $admin = qualityAdmin();

    $form = app(CreateFormAction::class)->execute(['code' => 'QA-SCORE-'.uniqid(), 'name' => 'Scoring Builder']);
    $version = app(CreateFormVersionAction::class)->execute($form->id);

    $component = Livewire::actingAs($admin)
        ->test(FormBuilder::class, ['form' => $form, 'version' => $version->id])
        ->set('sectionName', 'General')
        ->set('sectionWeight', 2)
        ->call('addSection')
        ->assertHasNoErrors()
        ->set('minScore', 80)
        ->set('partialCreditPercentage', 25)
        ->call('saveScoringConfiguration')
        ->assertHasNoErrors()
        ->set('classificationLabel', 'Aprobado')
        ->set('classificationMinScore', 60)
        ->set('classificationMaxScore', 100)
        ->call('saveClassification')
        ->assertHasNoErrors();

    $version->refresh();

    expect($version->sections()->firstOrFail()->weight)->toBe(2)
        ->and($version->min_score)->toBe(80)
        ->and($version->partial_credit_percentage)->toBe(25)
        ->and($version->classifications()->count())->toBe(1);

    $component->set('classificationPreviewScore', 75)->assertSee('Aprobado');
});

it('administra hallazgos criticos desde livewire', function () {
    $admin = qualityAdmin();

    Livewire::actingAs($admin)
        ->test(RedFlagIndex::class)
        ->call('openCreate')
        ->set('text', 'Hallazgo Livewire')
        ->set('impactType', 'cap')
        ->set('impactValue', 40)
        ->set('penalty', 0)
        ->call('save')
        ->assertHasNoErrors();

    $redFlag = RedFlagCriteria::where('criterio_text', 'Hallazgo Livewire')->firstOrFail();

    expect($redFlag->impact_type->value)->toBe('cap')
        ->and($redFlag->is_active)->toBeTrue();

    Livewire::actingAs($admin)
        ->test(RedFlagIndex::class)
        ->call('toggle', $redFlag->id);

    expect($redFlag->fresh()->is_active)->toBeFalse();
});
