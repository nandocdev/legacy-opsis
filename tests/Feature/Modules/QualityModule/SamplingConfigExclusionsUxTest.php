<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\ConnectModule\Models\CaseSubtype;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Interactions\CheckInteractionEligibilityAction;
use App\Modules\QualityModule\Actions\Queue\ConfigureQueueQualityAction;
use App\Modules\QualityModule\Actions\Sampling\NormalizeSamplingExclusionsAction;
use App\Modules\QualityModule\Actions\Sampling\UpsertSamplingTargetAction;
use App\Modules\QualityModule\Enums\InteractionEligibility;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Livewire\QualityDashboard;
use App\Modules\QualityModule\Livewire\QueueQualityConfig;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\SamplingTarget;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

function cp5Fixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_CP5_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $form = Form::create(['code' => 'QA-CP5-'.uniqid(), 'name' => 'CP5 Form', 'is_active' => true]);
    $draft = FormVersion::create([
        'form_id' => $form->id,
        'version' => 1,
        'status' => 'draft',
        'source' => 'test',
    ]);
    $section = FormSection::create([
        'form_version_id' => $draft->id,
        'name' => 'General',
        'orden' => 1,
    ]);
    $criteria = Criteria::create(['code' => 'CP5-'.uniqid()]);
    $criteriaVersion = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => 'Criterio CP5',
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
        'form_version_id' => $draft->id,
        'label' => 'Excelente',
        'min_score' => 90,
        'max_score' => 100,
        'color' => 'green',
    ]);

    $published = app(PublishFormVersionAction::class)->execute($draft);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    return compact('queue', 'form', 'published', 'admin');
}

it('valida configuracion de cola y metas rechazando formularios no publicados, estrategias no soportadas y contradicciones', function () {
    ['queue' => $queue, 'form' => $form, 'published' => $published] = cp5Fixture();
    $draftVersion = FormVersion::create(['form_id' => $form->id, 'version' => 2, 'status' => 'draft', 'source' => 'test']);

    $configure = app(ConfigureQueueQualityAction::class);
    $upsertTarget = app(UpsertSamplingTargetAction::class);

    // Formulario no publicado rechazado
    expect(fn () => $configure->execute($queue->id, $draftVersion->id, true, SamplingStrategy::Manual))
        ->toThrow(InvalidArgumentException::class);

    // Estrategias no soportadas rechazadas
    expect(fn () => $configure->execute($queue->id, $published->id, true, SamplingStrategy::Stratified))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $configure->execute($queue->id, $published->id, true, SamplingStrategy::RiskBased))
        ->toThrow(InvalidArgumentException::class);

    // Configuración válida
    $configure->execute($queue->id, $published->id, true, SamplingStrategy::Manual);

    // Período invertido, target negativo y estrategia contradictoria rechazados
    expect(fn () => $upsertTarget->execute(
        $queue->id,
        'monthly',
        now()->endOfMonth()->toDateString(),
        now()->startOfMonth()->toDateString(),
        null,
        5,
        SamplingStrategy::Manual,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn () => $upsertTarget->execute(
        $queue->id,
        'monthly',
        now()->startOfMonth()->toDateString(),
        now()->endOfMonth()->toDateString(),
        null,
        -1,
        SamplingStrategy::Manual,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn () => $upsertTarget->execute(
        $queue->id,
        'monthly',
        now()->startOfMonth()->toDateString(),
        now()->endOfMonth()->toDateString(),
        null,
        5,
        SamplingStrategy::Random,
    ))->toThrow(InvalidArgumentException::class);
});

it('normaliza, valida formato y respeta scope en exclusiones estructuradas', function () {
    $normalizer = app(NormalizeSamplingExclusionsAction::class);

    $teamA = Team::create(['name' => 'Team CP5 A']);
    $teamB = Team::create(['name' => 'Team CP5 B']);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));
    $teamA->update(['supervisor_id' => $supervisorA->id]);

    $empA = Employee::factory()->create(['team_id' => $teamA->id]);
    $empB = Employee::factory()->create(['team_id' => $teamB->id]);
    $queue = CallQueue::create(['name' => 'CSQ_SUB_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);
    $subtype = CaseSubtype::create(['queue_id' => $queue->id, 'code' => 'SUB-'.uniqid(), 'name' => 'Subtipo CP5 '.uniqid(), 'is_active' => true]);

    $normalized = $normalizer->execute([
        'employee_ids' => [$empA->id, (string) $empA->id],
        'case_subtype_ids' => [$subtype->id, $subtype->id],
        'phones' => [' 555-0101 ', '555-0101', ''],
    ], $supervisorA);

    expect($normalized)->toBe([
        'employee_ids' => [$empA->id],
        'case_subtype_ids' => [$subtype->id],
        'phones' => ['555-0101'],
    ]);

    // IDs inexistentes y teléfonos inválidos rechazados
    expect(fn () => $normalizer->execute(['employee_ids' => [99999999]]))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $normalizer->execute(['case_subtype_ids' => [99999999]]))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $normalizer->execute(['phones' => ['abc@invalid']]))
        ->toThrow(InvalidArgumentException::class);

    // Supervisor A no puede excluir empleado de Team B
    expect(fn () => $normalizer->execute(['employee_ids' => [$empB->id]], $supervisorA))
        ->toThrow(AuthorizationException::class);
});

it('administra exclusiones estructuradas desde QueueQualityConfig y las aplica en elegibilidad', function () {
    ['queue' => $queue, 'published' => $published, 'admin' => $admin] = cp5Fixture();

    $emp = Employee::factory()->create();
    $subtype = CaseSubtype::create(['queue_id' => $queue->id, 'code' => 'SUB-'.uniqid(), 'name' => 'Subtipo UI '.uniqid(), 'is_active' => true]);

    Livewire::actingAs($admin)
        ->test(QueueQualityConfig::class)
        ->set('selectedQueueId', $queue->id)
        ->set('formVersionId', $published->id)
        ->set('samplingStrategy', SamplingStrategy::Manual->value)
        ->set('periodStart', now()->startOfMonth()->toDateString())
        ->set('periodEnd', now()->endOfMonth()->toDateString())
        ->set('targetTotal', 5)
        ->set('excludedEmployeeIds', [$emp->id])
        ->set('excludedSubtypeIds', [$subtype->id])
        ->set('phoneInput', '555-9988, 555-9988')
        ->call('addPhoneExclusion')
        ->call('save')
        ->assertHasNoErrors();

    $target = SamplingTarget::where('queue_id', $queue->id)->first();
    expect($target?->exclusions)->toBe([
        'employee_ids' => [$emp->id],
        'case_subtype_ids' => [$subtype->id],
        'phones' => ['555-9988'],
    ]);

    $call = CallRecord::create([
        'cisco_call_id' => 'cp5-excl-'.uniqid(),
        'sequence_number' => 0,
        'queue_id' => $queue->id,
        'phone_number' => '555-9988',
        'ivr_started_at' => now()->subMinutes(10),
        'ivr_ended_at' => now()->subMinutes(5),
        'employee_id' => $emp->id,
        'case_subtype_id' => $subtype->id,
        'status' => 'closed',
        'closed_at' => now()->subMinutes(5),
    ]);

    $eligibility = app(CheckInteractionEligibilityAction::class)->execute($call->id);
    expect($eligibility->eligibility)->toBe(InteractionEligibility::Excluded);
});

it('presenta indicadores operacionales consolidados en QualityDashboard', function () {
    ['admin' => $admin] = cp5Fixture();

    Livewire::actingAs($admin)
        ->test(QualityDashboard::class)
        ->assertOk()
        ->assertSee('Por iniciar')
        ->assertSee('Disponibles')
        ->assertSee('Sobrecumplimiento')
        ->assertSee('Vencidas');
});
