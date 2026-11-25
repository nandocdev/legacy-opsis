<?php

declare(strict_types=1);

use App\Modules\QualityModule\Livewire\Forms\CriteriaFormData;

test('TeamEvaluationSelector registrado en ModuleServiceProvider', function () {
    $contents = file_get_contents(app_path('Modules/QualityModule/Providers/ModuleServiceProvider.php'));
    expect($contents)->toContain('quality.team-evaluation-selector');
});

test('CriteriaVersionCreated event tiene listener registrado', function () {
    $contents = file_get_contents(app_path('Modules/QualityModule/Providers/ModuleServiceProvider.php'));
    expect($contents)->toContain('CriteriaVersionCreated::class');
    expect($contents)->toContain('LogCriteriaVersionCreated::class');
});

test('CriteriaFormData Form Object existe', function () {
    expect(class_exists(CriteriaFormData::class))->toBeTrue();
});

test('CriteriaForm usa CriteriaFormData', function () {
    $contents = file_get_contents(app_path('Modules/QualityModule/Livewire/CriteriaForm.php'));
    expect($contents)->toContain('CriteriaFormData');
});
