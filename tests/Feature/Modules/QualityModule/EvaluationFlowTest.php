<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Evaluations\FinalizeEvaluationAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleCallRecordsAction;
use App\Modules\QualityModule\Actions\Interactions\StartEvaluationAction;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Livewire\EvaluationIndex;
use App\Modules\QualityModule\Livewire\EvaluationResult;
use App\Modules\QualityModule\Livewire\EvaluationStation;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Livewire\Livewire;

function qualityFlowFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_FLOW_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create(['code' => 'QA-FLOW-'.uniqid(), 'name' => 'Flow Form', 'is_active' => true]);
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
    $criteria = Criteria::create(['code' => 'FLOW-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio de flujo',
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

    $call = CallRecord::create([
        'cisco_call_id' => 'flow-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-0202',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $employee->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    return compact('queue', 'form', 'version', 'published', 'criteriaVersion', 'evaluator', 'employee', 'call');
}

it('lista solo interacciones elegibles y evita duplicados al iniciar', function () {
    ['queue' => $queue, 'call' => $call, 'evaluator' => $evaluator] = qualityFlowFixture();

    $eligible = app(FindEligibleCallRecordsAction::class)->execute(['queue_id' => $queue->id]);

    expect(collect($eligible->items())->pluck('id'))->toContain($call->id);

    $evaluation = app(StartEvaluationAction::class)->execute($call->id, $evaluator->id);

    expect($evaluation->status)->toBe(EvaluationStatus::InProgress)
        ->and($evaluation->form_version_id)->not->toBeNull();

    $same = app(StartEvaluationAction::class)->execute($call->id, $evaluator->id);

    expect($same->id)->toBe($evaluation->id);

    $after = app(FindEligibleCallRecordsAction::class)->execute(['queue_id' => $queue->id]);

    expect(collect($after->items())->pluck('id'))->not->toContain($call->id);
});

it('completa el flujo borrador finalizacion y resultado', function () {
    ['call' => $call, 'evaluator' => $evaluator, 'criteriaVersion' => $criteriaVersion] = qualityFlowFixture();

    $evaluation = app(StartEvaluationAction::class)->execute($call->id, $evaluator->id);

    Livewire::actingAs($evaluator)
        ->test(EvaluationStation::class, ['evaluation' => $evaluation])
        ->set("answers.{$criteriaVersion->id}.respuesta", 'cumple')
        ->set("answers.{$criteriaVersion->id}.comentario", 'Cumple el procedimiento')
        ->call('saveDraft')
        ->assertHasNoErrors();

    expect($evaluation->fresh()->score_final)->toBe(100)
        ->and($evaluation->fresh()->status)->toBe(EvaluationStatus::InProgress);

    Livewire::actingAs($evaluator)
        ->test(EvaluationStation::class, ['evaluation' => $evaluation->fresh()])
        ->set("answers.{$criteriaVersion->id}.respuesta", 'cumple')
        ->set("answers.{$criteriaVersion->id}.comentario", 'Cumple el procedimiento')
        ->call('finalize')
        ->assertHasNoErrors();

    expect($evaluation->fresh()->status)->toBe(EvaluationStatus::Completed)
        ->and($evaluation->fresh()->classification)->toBe('Excelente');

    $this->actingAs($evaluator)->get(route('quality.evaluations.result', $evaluation->id))->assertOk();
});

it('renderiza la bandeja con filtros de alcance', function () {
    ['evaluator' => $evaluator] = qualityFlowFixture();

    Livewire::actingAs($evaluator)
        ->test(EvaluationIndex::class)
        ->set('scope', 'mine')
        ->assertOk();
});

it('renderiza el resultado como componente livewire', function () {
    ['call' => $call, 'evaluator' => $evaluator, 'criteriaVersion' => $criteriaVersion] = qualityFlowFixture();

    $evaluation = app(StartEvaluationAction::class)->execute($call->id, $evaluator->id);

    app(FinalizeEvaluationAction::class)->execute($evaluation, [
        $criteriaVersion->id => ['respuesta' => 'cumple', 'comentario' => 'OK'],
    ]);

    Livewire::actingAs($evaluator)
        ->test(EvaluationResult::class, ['evaluation' => $evaluation->fresh()])
        ->assertOk();
});

it('permite al agente abrir su resultado por enlace directo y bloquea a terceros', function () {
    ['call' => $call, 'evaluator' => $evaluator, 'employee' => $employee, 'criteriaVersion' => $criteriaVersion] = qualityFlowFixture();

    $evaluation = app(StartEvaluationAction::class)->execute($call->id, $evaluator->id);
    app(FinalizeEvaluationAction::class)->execute($evaluation, [
        $criteriaVersion->id => ['respuesta' => 'cumple', 'comentario' => 'OK'],
    ]);

    $agent = User::factory()->create();
    $employee->update(['user_id' => $agent->id]);

    $this->actingAs($agent)->get(route('quality.evaluations.result', $evaluation->id))->assertOk();

    $stranger = User::factory()->create();
    $this->actingAs($stranger)->get(route('quality.evaluations.result', $evaluation->id))->assertForbidden();
});
