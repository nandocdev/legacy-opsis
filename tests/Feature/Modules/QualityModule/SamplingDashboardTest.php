<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Livewire\QualityDashboard;
use App\Modules\QualityModule\Livewire\QueueQualityConfig;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
use Livewire\Livewire;

function samplingDashboardFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_SAMPLING_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);
    $user = User::factory()->create();
    $employee = Employee::factory()->create();

    return compact('queue', 'user', 'employee');
}

it('calcula el cumplimiento del muestreo', function () {
    ['queue' => $queue, 'user' => $user, 'employee' => $employee] = samplingDashboardFixture();

    SamplingTarget::create([
        'queue_id' => $queue->id,
        'period_type' => 'monthly',
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'target_total' => 10,
        'strategy' => 'manual',
        'is_active' => true,
    ]);

    foreach (range(1, 4) as $index) {
        Evaluation::create([
            'queue_id' => $queue->id,
            'employee_id' => $employee->id,
            'evaluator_id' => $user->id,
            'dteval' => now()->toDateString(),
            'tmeval' => now()->toTimeString(),
            'score' => 80,
            'score_final' => 80,
            'status' => 'completed',
        ]);
    }

    $result = app(CalculateSamplingComplianceAction::class)->execute(
        $queue->id,
        now()->startOfMonth(),
        now()->endOfMonth(),
    );

    expect($result['target'])->toBe(10)
        ->and($result['completed'])->toBe(4)
        ->and($result['pending'])->toBe(6)
        ->and($result['compliance'])->toBe(40);
});

it('construye los indicadores del panel sin duplicar consultas de presentacion', function () {
    ['queue' => $queue, 'user' => $user, 'employee' => $employee] = samplingDashboardFixture();

    SamplingTarget::create([
        'queue_id' => $queue->id,
        'period_type' => 'monthly',
        'period_start' => now()->startOfMonth()->toDateString(),
        'period_end' => now()->endOfMonth()->toDateString(),
        'target_total' => 8,
        'strategy' => 'manual',
        'is_active' => true,
    ]);

    $criteria = Criteria::create(['code' => 'DASH-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio dashboard',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);

    foreach ([90, 70] as $score) {
        $evaluation = Evaluation::create([
            'queue_id' => $queue->id,
            'employee_id' => $employee->id,
            'evaluator_id' => $user->id,
            'dteval' => now()->toDateString(),
            'tmeval' => now()->toTimeString(),
            'score' => $score,
            'score_final' => $score,
            'status' => 'completed',
            'has_redflag' => $score < 80,
        ]);

        EvaluationScore::create([
            'evaluation_id' => $evaluation->id,
            'criteria_version_id' => $criteriaVersion->id,
            'criterio_text' => 'Criterio dashboard',
            'respuesta' => 'no_cumple',
            'peso' => 10,
            'es_aplicable' => true,
            'puntaje_obtenido' => 0,
        ]);
    }

    $data = app(BuildQualityDashboardAction::class)->execute([
        'date_from' => now()->startOfMonth()->toDateString(),
        'date_to' => now()->endOfMonth()->toDateString(),
    ]);

    expect($data['completed'])->toBe(2)
        ->and($data['planned'])->toBe(8)
        ->and($data['pending'])->toBe(6)
        ->and($data['average'])->toBe(80.0)
        ->and($data['with_red_flags'])->toBe(1)
        ->and($data['top_failed_criteria']->first()->total)->toBe(2);
});

it('configura formulario y muestreo desde livewire', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    ['queue' => $queue] = samplingDashboardFixture();

    $form = Form::create(['code' => 'QA-CONF-'.uniqid(), 'name' => 'Config Form', 'is_active' => true]);
    $version = FormVersion::create([
        'form_id' => $form->id,
        'version' => 1,
        'status' => 'published',
        'published_at' => now(),
        'source' => 'test',
    ]);

    Livewire::actingAs($admin)
        ->test(QueueQualityConfig::class)
        ->set('selectedQueueId', $queue->id)
        ->set('formVersionId', $version->id)
        ->set('periodStart', now()->startOfMonth()->toDateString())
        ->set('periodEnd', now()->endOfMonth()->toDateString())
        ->set('targetPerAgent', 2)
        ->set('targetTotal', 10)
        ->call('save')
        ->assertHasNoErrors();

    expect(QueueConfiguration::where('queue_id', $queue->id)->first()?->form_version_id)->toBe($version->id)
        ->and(SamplingTarget::where('queue_id', $queue->id)->first()?->target_total)->toBe(10);
});

it('permite consultar panel y configuracion de cola', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $this->actingAs($admin)->get(route('quality.dashboard'))->assertOk();
    $this->actingAs($admin)->get(route('quality.queues.criteria'))->assertOk();
    Livewire::actingAs($admin)->test(QualityDashboard::class)->assertOk();
});
