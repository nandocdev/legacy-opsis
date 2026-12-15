<?php

declare(strict_types=1);

use App\Modules\QualityModule\Livewire\CalibrationCompare;
use App\Modules\QualityModule\Livewire\CalibrationCreate;
use App\Modules\QualityModule\Livewire\CalibrationEvaluationEntry;
use App\Modules\QualityModule\Livewire\CalibrationForm;
use App\Modules\QualityModule\Livewire\CalibrationIndex;
use App\Modules\QualityModule\Livewire\CalibrationShow;
use App\Modules\QualityModule\Livewire\CoachingFollowUp;
use App\Modules\QualityModule\Livewire\CoachingForm;
use App\Modules\QualityModule\Livewire\CoachingIndex;
use App\Modules\QualityModule\Livewire\CoachingShow;
use App\Modules\QualityModule\Livewire\CriteriaForm;
use App\Modules\QualityModule\Livewire\CriteriaList;
use App\Modules\QualityModule\Livewire\CriteriaShow;
use App\Modules\QualityModule\Livewire\EvaluationIndex;
use App\Modules\QualityModule\Livewire\EvaluationResult;
use App\Modules\QualityModule\Livewire\EvaluationStation;
use App\Modules\QualityModule\Livewire\EvaluatorAssignmentIndex;
use App\Modules\QualityModule\Livewire\FeedbackForm;
use App\Modules\QualityModule\Livewire\FormBuilder;
use App\Modules\QualityModule\Livewire\FormForm;
use App\Modules\QualityModule\Livewire\FormIndex;
use App\Modules\QualityModule\Livewire\FormShow;
use App\Modules\QualityModule\Livewire\ImprovementPlanForm;
use App\Modules\QualityModule\Livewire\ImprovementPlanIndex;
use App\Modules\QualityModule\Livewire\ImprovementPlanShow;
use App\Modules\QualityModule\Livewire\InteractionSelector;
use App\Modules\QualityModule\Livewire\QualityDashboard;
use App\Modules\QualityModule\Livewire\QualityIntelligence;
use App\Modules\QualityModule\Livewire\QueueQualityConfig;
use App\Modules\QualityModule\Livewire\RedFlagIndex;
use Illuminate\Support\Facades\Route;

Route::get('/evaluaciones', EvaluationIndex::class)
    ->middleware('can:quality.evaluations.view')
    ->name('evaluations.index');

Route::get('/evaluaciones/crear', InteractionSelector::class)
    ->middleware('can:quality.evaluations.create')
    ->name('evaluations.create');

Route::get('/evaluaciones/{evaluation}', EvaluationStation::class)
    ->name('evaluations.show');

Route::get('/evaluaciones/{evaluation}/resultado', EvaluationResult::class)
    ->name('evaluations.result');

Route::get('/evaluaciones/{evaluation}/feedback', FeedbackForm::class)
    ->middleware('can:quality.feedback.create')
    ->name('feedback.create');

Route::get('/evaluaciones/{evaluation}/calibrar-legado', CalibrationForm::class)
    ->middleware('can:quality.calibrations.create')
    ->name('calibrations.legacy');

Route::get('/criterios', CriteriaList::class)
    ->middleware('can:quality.criteria.view')
    ->name('criteria.index');

Route::get('/criterios/crear', CriteriaForm::class)
    ->middleware('can:quality.criteria.create')
    ->name('criteria.create');

Route::get('/criterios/{criteria}/editar', CriteriaForm::class)
    ->middleware('can:quality.criteria.update')
    ->name('criteria.edit');

Route::get('/colas/criterios', QueueQualityConfig::class)
    ->middleware('can:quality.criteria.view')
    ->name('queues.criteria');

Route::get('/asignaciones', EvaluatorAssignmentIndex::class)
    ->middleware('can:quality.assignments.view')
    ->name('assignments.index');

Route::get('/panel', QualityDashboard::class)
    ->middleware('can:quality.dashboard.view')
    ->name('dashboard');

Route::get('/inteligencia', QualityIntelligence::class)
    ->middleware('can:quality.dashboard.view')
    ->name('intelligence');

Route::get('/criterios/{criteria}', CriteriaShow::class)
    ->middleware('can:quality.criteria.view')
    ->name('criteria.show');

Route::get('/hallazgos', RedFlagIndex::class)
    ->middleware('can:quality.redflags.view')
    ->name('red-flags.index');

Route::get('/formularios', FormIndex::class)
    ->middleware('can:quality.forms.view')
    ->name('forms.index');

Route::get('/formularios/crear', FormForm::class)
    ->middleware('can:quality.forms.manage')
    ->name('forms.create');

Route::get('/formularios/{form}/editar', FormForm::class)
    ->middleware('can:quality.forms.manage')
    ->name('forms.edit');

Route::get('/formularios/{form}/editor', FormBuilder::class)
    ->middleware('can:quality.forms.manage')
    ->name('forms.builder');

Route::get('/formularios/{form}', FormShow::class)
    ->middleware('can:quality.forms.view')
    ->name('forms.show');

Route::get('/coaching', CoachingIndex::class)
    ->middleware('can:quality.coaching.view')
    ->name('coaching.index');

Route::get('/coaching/crear', CoachingForm::class)
    ->middleware('can:quality.coaching.manage')
    ->name('coaching.create');

Route::get('/coaching/planes', ImprovementPlanIndex::class)
    ->middleware('can:quality.coaching.view')
    ->name('coaching.plans.index');

Route::get('/coaching/planes/crear', ImprovementPlanForm::class)
    ->middleware('can:quality.coaching.manage')
    ->name('coaching.plans.create');

Route::get('/coaching/planes/{plan}', ImprovementPlanShow::class)
    ->name('coaching.plans.show');

Route::get('/coaching/{session}', CoachingShow::class)
    ->name('coaching.show');

Route::get('/coaching/{session}/seguimiento', CoachingFollowUp::class)
    ->middleware('can:quality.coaching.manage')
    ->name('coaching.follow-up');

Route::get('/calibraciones', CalibrationIndex::class)
    ->middleware('can:quality.calibrations.view')
    ->name('calibrations.index');

Route::get('/calibraciones/crear', CalibrationCreate::class)
    ->middleware('can:quality.calibrations.create')
    ->name('calibrations.create');

Route::get('/calibraciones/{session}/evaluacion', CalibrationEvaluationEntry::class)
    ->middleware('can:quality.calibrations.view')
    ->name('calibrations.evaluate');

Route::get('/calibraciones/{session}/comparar', CalibrationCompare::class)
    ->middleware('can:quality.calibrations.compare')
    ->name('calibrations.compare');

Route::get('/calibraciones/{session}', CalibrationShow::class)
    ->name('calibrations.show');
