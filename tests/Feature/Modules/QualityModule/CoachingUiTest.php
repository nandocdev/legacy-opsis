<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Coaching\CompleteCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\CreateCoachingSessionAction;
use App\Modules\QualityModule\DTOs\CreateCoachingSessionDTO;
use App\Modules\QualityModule\Livewire\CoachingFollowUp;
use App\Modules\QualityModule\Livewire\CoachingIndex;
use App\Modules\QualityModule\Livewire\ImprovementPlanForm;
use App\Modules\QualityModule\Livewire\ImprovementPlanIndex;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\ImprovementPlan;
use Livewire\Livewire;

function coachingUiFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_UI_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);
    $employee = Employee::factory()->create();
    $agent = User::factory()->create();
    $employee->update(['user_id' => $agent->id]);
    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $evaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $admin->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 70,
        'score_final' => 70,
        'status' => 'completed',
    ]);

    $session = app(CreateCoachingSessionAction::class)->execute(new CreateCoachingSessionDTO(
        evaluation_id: $evaluation->id,
        owner_id: $admin->id,
        created_by: $admin->id,
        scheduled_at: now()->addDay()->format('Y-m-d H:i:s'),
    ));

    return compact('queue', 'employee', 'agent', 'admin', 'evaluation', 'session');
}

it('expone las rutas de coaching y planes', function () {
    ['admin' => $admin, 'session' => $session] = coachingUiFixture();

    app(CompleteCoachingSessionAction::class)->execute($session);

    $this->actingAs($admin)->get(route('quality.coaching.index'))->assertOk();
    $this->actingAs($admin)->get(route('quality.coaching.create'))->assertOk();
    $this->actingAs($admin)->get(route('quality.coaching.show', $session->id))->assertOk();
    $this->actingAs($admin)->get(route('quality.coaching.follow-up', $session->id))->assertOk();
    $this->actingAs($admin)->get(route('quality.coaching.plans.index'))->assertOk();
    $this->actingAs($admin)->get(route('quality.coaching.plans.create'))->assertOk();
});

it('renderiza la bandeja con las tres pestañas', function () {
    ['admin' => $admin] = coachingUiFixture();

    Livewire::actingAs($admin)->test(CoachingIndex::class)->assertOk();
    Livewire::actingAs($admin)->test(CoachingIndex::class)->call('setTab', 'commitments')->assertOk();
    Livewire::actingAs($admin)->test(CoachingIndex::class)->call('setTab', 'plans')->assertOk();
    Livewire::actingAs($admin)->test(ImprovementPlanIndex::class)->assertOk();
});

it('registra un seguimiento desde el componente de seguimiento', function () {
    ['admin' => $admin, 'session' => $session] = coachingUiFixture();

    app(CompleteCoachingSessionAction::class)->execute($session);

    Livewire::actingAs($admin)
        ->test(CoachingFollowUp::class, ['session' => $session])
        ->set('followUpProgress', 'Avance desde UI')
        ->call('recordFollowUp')
        ->assertHasNoErrors();

    expect($session->followUps()->count())->toBe(1);
});

it('crea un plan desde el componente y lo muestra', function () {
    ['admin' => $admin, 'employee' => $employee, 'evaluation' => $evaluation, 'session' => $session] = coachingUiFixture();

    Livewire::actingAs($admin)
        ->test(ImprovementPlanForm::class)
        ->set('employeeId', $employee->id)
        ->set('title', 'Plan UI')
        ->set('problem', 'Problema')
        ->set('objective', 'Objetivo')
        ->set('indicator', 'Indicador')
        ->set('startDate', now()->toDateString())
        ->set('dueDate', now()->addMonth()->toDateString())
        ->set('evaluationIds', [$evaluation->id])
        ->set('sessionIds', [$session->id])
        ->set('actions.0.description', 'Acción UI')
        ->set('actions.0.owner_id', $admin->id)
        ->call('submit')
        ->assertHasNoErrors();

    $plan = ImprovementPlan::where('title', 'Plan UI')->firstOrFail();

    $this->actingAs($admin)->get(route('quality.coaching.plans.show', $plan->id))->assertOk();
});

it('integra coaching en el resultado de evaluación', function () {
    ['admin' => $admin, 'evaluation' => $evaluation] = coachingUiFixture();

    $this->actingAs($admin)->get(route('quality.evaluations.result', $evaluation->id))->assertOk();
});
