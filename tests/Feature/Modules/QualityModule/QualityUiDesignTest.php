<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\FilesystemModule\Models\File;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Livewire\CalibrationIndex;
use App\Modules\QualityModule\Livewire\CoachingIndex;
use App\Modules\QualityModule\Livewire\EvaluationIndex;
use App\Modules\QualityModule\Livewire\EvaluationResult;
use App\Modules\QualityModule\Livewire\EvaluationStation;
use App\Modules\QualityModule\Livewire\QualityDashboard;
use App\Modules\QualityModule\Livewire\QualityIntelligence;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormRedFlag;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\Interaction;
use App\Modules\QualityModule\Models\ManualInteraction;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use App\Shared\Helpers\MenuHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

function qaUiFixture(): array
{
    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $queue = CallQueue::create(['name' => 'CSQ_UI_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);

    $form = Form::create(['code' => 'QA-UI-'.uniqid(), 'name' => 'UI Form', 'is_active' => true]);
    $version = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'draft', 'source' => 'test']);
    $section = FormSection::create(['form_version_id' => $version->id, 'name' => 'General', 'orden' => 1]);
    $criteria = Criteria::create(['code' => 'UI-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio UI',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);
    FormCriterion::create(['form_section_id' => $section->id, 'criteria_version_id' => $criteriaVersion->id, 'orden' => 1, 'weight' => 10]);
    $version->update(['status' => 'published', 'published_at' => now()]);

    $redFlagCriteria = RedFlagCriteria::create([
        'criterio_text' => 'Falta crítica UI',
        'perdida' => 25,
        'impact_type' => FindingImpact::Penalty,
        'impact_value' => 25,
        'is_active' => true,
    ]);
    FormRedFlag::create(['form_version_id' => $version->id, 'red_flag_criteria_id' => $redFlagCriteria->id]);

    QueueConfiguration::create([
        'queue_id' => $queue->id,
        'form_version_id' => $version->id,
        'sampling_strategy' => 'manual',
        'sampling_mode' => 'manual',
        'is_active' => true,
    ]);

    $team = Team::create(['name' => 'UI Team '.uniqid(), 'is_active' => true]);
    $agent = Employee::factory()->create(['team_id' => $team->id]);

    $file = File::create([
        'user_id' => $admin->id,
        'name' => 'ui.mp4',
        'original_name' => 'ui.mp4',
        'path' => 'qa/ui.mp4',
        'disk' => 'local',
        'size' => 1024,
        'mime_type' => 'video/mp4',
        'extension' => 'mp4',
        'is_public' => false,
    ]);
    $manual = ManualInteraction::create([
        'file_id' => $file->id,
        'source_file_path' => 'OBS/ui',
        'clip_duration_seconds' => 90,
        'clip_checksum' => hash('sha256', uniqid('ui', true)),
        'agent_employee_id' => $agent->id,
        'queue_id' => $queue->id,
        'call_started_at' => now()->subHour(),
        'call_duration_seconds' => 90,
        'extracted_by_user_id' => $admin->id,
        'extracted_at' => now(),
    ]);
    $interaction = Interaction::create([
        'source_type' => 'manual_clip_manual_metadata',
        'manual_interaction_id' => $manual->id,
        'agent_employee_id' => $agent->id,
        'queue_id' => $queue->id,
        'call_started_at' => now()->subHour(),
        'call_duration_seconds' => 90,
        'file_id' => $file->id,
        'clip_checksum' => $manual->clip_checksum,
        'metadata_source' => 'manual',
        'created_by_user_id' => $admin->id,
    ]);
    $evaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'interaction_id' => $interaction->id,
        'employee_id' => $agent->id,
        'evaluator_id' => $admin->id,
        'form_version_id' => $version->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 80,
        'score_base' => 80,
        'score_final' => 80,
        'status' => EvaluationStatus::InProgress->value,
    ]);

    return compact('admin', 'evaluation');
}

function qaUiWithoutLazyLoads(callable $callback): mixed
{
    Model::preventLazyLoading(true);

    try {
        return $callback();
    } finally {
        Model::preventLazyLoading(false);
    }
}

it('renderiza la bandeja con filtros, badges y vacíos sin lazy loading', function () {
    ['admin' => $admin] = qaUiFixture();

    qaUiWithoutLazyLoads(fn () => Livewire::actingAs($admin)->test(EvaluationIndex::class)
        ->assertOk()
        ->assertSee('Evaluaciones de Calidad')
        ->assertSee('Mis equipos asignados'));
});

it('renderiza la estación con contexto, hallazgos prominentes y barra persistente sin lazy loading', function () {
    ['admin' => $admin, 'evaluation' => $evaluation] = qaUiFixture();

    qaUiWithoutLazyLoads(fn () => Livewire::actingAs($admin)->test(EvaluationStation::class, ['evaluation' => $evaluation])
        ->assertOk()
        ->assertSee('Contexto de la interacción')
        ->assertSee('Hallazgos críticos')
        ->assertSee('Guardar borrador')
        ->assertSee('Crítico'));
});

it('renderiza el resultado en modo lectura con origen separado sin lazy loading', function () {
    ['admin' => $admin, 'evaluation' => $evaluation] = qaUiFixture();
    $evaluation->update(['status' => EvaluationStatus::Completed->value]);

    qaUiWithoutLazyLoads(fn () => Livewire::actingAs($admin)->test(EvaluationResult::class, ['evaluation' => $evaluation])
        ->assertOk()
        ->assertSee('Origen de la interacción')
        ->assertSee('Hallazgos críticos'));
});

it('renderiza panel e inteligencia con n visible sin lazy loading', function () {
    ['admin' => $admin] = qaUiFixture();

    qaUiWithoutLazyLoads(function () use ($admin) {
        Livewire::actingAs($admin)->test(QualityDashboard::class)
            ->assertOk()
            ->assertSee('Panel de Calidad');

        Livewire::actingAs($admin)->test(QualityIntelligence::class)
            ->assertOk()
            ->assertSee('Indicadores de Calidad');
    });
});

it('renderiza calibración y coaching sin lazy loading', function () {
    ['admin' => $admin] = qaUiFixture();

    qaUiWithoutLazyLoads(function () use ($admin) {
        Livewire::actingAs($admin)->test(CalibrationIndex::class)->assertOk();
        Livewire::actingAs($admin)->test(CoachingIndex::class)->assertOk();
    });
});

it('las vistas QA usan solo tokens wfm sin hardcode fuera de tokens', function () {
    $forbidden = ['slate-', 'gray-', 'font-mono', 'rounded-xl', 'rounded-2xl', 'rounded-lg', 'shadow-lg', 'shadow-xl', 'gradient', 'bg-[#', 'text-[#'];

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(app_path('Modules/QualityModule/Resources/Views/livewire'), FilesystemIterator::SKIP_DOTS)
    );

    $violations = [];
    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $content = file_get_contents($file->getPathname());
        foreach ($forbidden as $pattern) {
            if (str_contains($content, $pattern)) {
                $violations[] = $file->getFilename().':'.$pattern;
            }
        }
        if (preg_match('/bg-white(?![\/\w-])/', $content) === 1) {
            $violations[] = $file->getFilename().':bg-white';
        }
    }

    expect($violations)->toBe([]);
});

it('todas las rutas quality tienen middleware can alineado', function () {
    $missing = [];
    foreach (Route::getRoutes()->getRoutesByName() as $name => $route) {
        if (! str_starts_with($name, 'quality.')) {
            continue;
        }
        $can = collect($route->gatherMiddleware())->first(fn ($m) => str_starts_with($m, 'can:'));
        if ($can === null) {
            $missing[] = $name;
        }
    }

    expect($missing)->toBe([]);
});

it('el sidebar Calidad sigue el orden definitivo sin duplicados fuera del bloque', function () {
    $method = new ReflectionMethod(MenuHelper::class, 'buildItems');
    $method->setAccessible(true);
    $items = $method->invoke(null);

    $quality = collect($items)->firstWhere('label', 'Calidad');
    expect($quality)->not->toBeNull();

    $labels = collect($quality['submenu'])->pluck('label')->all();
    expect($labels)->toBe([
        'Panel de Calidad',
        'Evaluaciones',
        'Coaching y Feedback',
        'Calibración',
        'Indicadores de Calidad',
        'Administración de QA',
    ]);
    expect($quality['permission'])->toBeArray();

    $flat = [];
    $collect = function (array $nodes) use (&$collect, &$flat): void {
        foreach ($nodes as $node) {
            if (isset($node['route'])) {
                $flat[] = $node['route'];
            }
            if (isset($node['submenu'])) {
                $collect($node['submenu']);
            }
        }
    };
    $collect($items);
    $qualityRoutes = array_filter($flat, fn ($r) => str_starts_with($r, 'quality.'));

    $outside = [];
    $walk = function (array $nodes, bool $insideQuality) use (&$walk, &$outside): void {
        foreach ($nodes as $node) {
            $isQuality = $insideQuality || (($node['label'] ?? null) === 'Calidad');
            if (isset($node['route']) && str_starts_with($node['route'], 'quality.') && ! $isQuality) {
                $outside[] = $node['route'];
            }
            if (isset($node['submenu'])) {
                $walk($node['submenu'], $isQuality);
            }
        }
    };
    $walk($items, false);

    expect($outside)->toBe([])
        ->and(count($qualityRoutes))->toBe(count(array_unique($qualityRoutes)));
});
