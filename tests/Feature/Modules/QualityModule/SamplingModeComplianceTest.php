<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Enums\SamplingMode;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;

function samplingModeQueue(SamplingMode $mode): array
{
    $queue = CallQueue::create(['name' => 'CSQ_SM_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);

    $form = Form::create(['code' => 'QA-SM-'.uniqid(), 'name' => 'SM Form', 'is_active' => true]);
    $version = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'draft', 'source' => 'test']);
    $section = FormSection::create(['form_version_id' => $version->id, 'name' => 'General', 'orden' => 1]);
    $criteria = Criteria::create(['code' => 'SM-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio SM',
        'puntaje' => 10,
        'valid_from' => now()->toDateString(),
    ]);
    FormCriterion::create(['form_section_id' => $section->id, 'criteria_version_id' => $criteriaVersion->id, 'orden' => 1, 'weight' => 10]);
    $published = app(PublishFormVersionAction::class)->execute($version);

    QueueConfiguration::create([
        'queue_id' => $queue->id,
        'form_version_id' => $published->id,
        'sampling_strategy' => 'manual',
        'sampling_mode' => $mode,
        'is_active' => true,
    ]);

    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-admin', 'web'));
    $employee = Employee::factory()->create();

    return [$queue, $evaluator, $employee];
}

it('modo acd calcula disponibles desde call_records', function () {
    [$queue, $evaluator, $employee] = samplingModeQueue(SamplingMode::Acd);

    CallRecord::create([
        'cisco_call_id' => 'sm-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0601',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employee->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    $result = app(CalculateSamplingComplianceAction::class)->execute(
        $queue->id, now()->startOfMonth(), now()->endOfMonth(), $evaluator->id,
    );

    expect($result['sampling_mode'])->toBe('acd')
        ->and($result['is_declared'])->toBeFalse()
        ->and($result['available'])->toBeGreaterThanOrEqual(1);
});

it('modo mixed cuenta evaluaciones A+B en completadas', function () {
    [$queue, $evaluator, $employee] = samplingModeQueue(SamplingMode::Mixed);

    Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $evaluator->id,
        'status' => 'completed',
        'dteval' => now()->toDateString(),
    ]);

    $result = app(CalculateSamplingComplianceAction::class)->execute(
        $queue->id, now()->startOfMonth(), now()->endOfMonth(), $evaluator->id,
    );

    expect($result['sampling_mode'])->toBe('mixed')
        ->and($result['is_declared'])->toBeFalse()
        ->and($result['completed'])->toBeGreaterThanOrEqual(1);
});

it('modo manual no tiene universo ACD y etiqueta declarado', function () {
    [$queue, $evaluator, $employee] = samplingModeQueue(SamplingMode::Manual);

    Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $evaluator->id,
        'status' => 'completed',
        'dteval' => now()->toDateString(),
    ]);

    $result = app(CalculateSamplingComplianceAction::class)->execute(
        $queue->id, now()->startOfMonth(), now()->endOfMonth(), $evaluator->id,
    );

    expect($result['sampling_mode'])->toBe('manual')
        ->and($result['is_declared'])->toBeTrue()
        ->and($result['available'])->toBeNull()
        ->and($result['strategy'])->toBeNull()
        ->and($result['sampling_mode_label'])->toBe(SamplingMode::Manual->label());
});
