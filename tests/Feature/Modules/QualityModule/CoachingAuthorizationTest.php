<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Coaching\CreateCoachingSessionAction;
use App\Modules\QualityModule\DTOs\CreateCoachingSessionDTO;
use App\Modules\QualityModule\Models\Evaluation;

function coachingAuthFixture(): array
{
    $queue = CallQueue::create(['name' => 'CSQ_AUTH_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('supervisor', 'web'));
    $teamA = Team::create(['name' => 'Team A '.uniqid(), 'supervisor_id' => $supervisorA->id, 'is_active' => true]);
    $agentUserA = User::factory()->create();
    $employeeA = Employee::factory()->create(['team_id' => $teamA->id, 'user_id' => $agentUserA->id]);

    $supervisorB = User::factory()->create();
    $supervisorB->assignRole(Role::findByName('supervisor', 'web'));
    $teamB = Team::create(['name' => 'Team B '.uniqid(), 'supervisor_id' => $supervisorB->id, 'is_active' => true]);
    $agentUserB = User::factory()->create();
    $employeeB = Employee::factory()->create(['team_id' => $teamB->id, 'user_id' => $agentUserB->id]);

    $evaluationA = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employeeA->id,
        'evaluator_id' => $supervisorA->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 70,
        'score_final' => 70,
        'status' => 'completed',
    ]);
    $evaluationB = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $employeeB->id,
        'evaluator_id' => $supervisorB->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 70,
        'score_final' => 70,
        'status' => 'completed',
    ]);

    $create = fn (Evaluation $evaluation, User $owner) => app(CreateCoachingSessionAction::class)->execute(new CreateCoachingSessionDTO(
        evaluation_id: $evaluation->id,
        owner_id: $owner->id,
        created_by: $owner->id,
        scheduled_at: now()->addDay()->format('Y-m-d H:i:s'),
    ));

    return [
        'sessionA' => $create($evaluationA, $supervisorA),
        'sessionB' => $create($evaluationB, $supervisorB),
        'supervisorA' => $supervisorA,
        'supervisorB' => $supervisorB,
        'agentUserA' => $agentUserA,
        'agentUserB' => $agentUserB,
    ];
}

it('limita al supervisor a su equipo', function () {
    ['sessionA' => $sessionA, 'sessionB' => $sessionB, 'supervisorA' => $supervisorA] = coachingAuthFixture();

    $this->actingAs($supervisorA)->get(route('quality.coaching.show', $sessionA->id))->assertOk();
    $this->actingAs($supervisorA)->get(route('quality.coaching.show', $sessionB->id))->assertForbidden();
});

it('limita al agente a su propia información', function () {
    ['sessionA' => $sessionA, 'sessionB' => $sessionB, 'agentUserA' => $agentUserA] = coachingAuthFixture();

    $this->actingAs($agentUserA)->get(route('quality.coaching.show', $sessionA->id))->assertOk();
    $this->actingAs($agentUserA)->get(route('quality.coaching.show', $sessionB->id))->assertForbidden();
    $this->actingAs($agentUserA)->get(route('quality.coaching.index'))->assertForbidden();
});

it('permite al auditor solo lectura', function () {
    ['sessionA' => $sessionA] = coachingAuthFixture();

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    $this->actingAs($auditor)->get(route('quality.coaching.show', $sessionA->id))->assertOk();
    $this->actingAs($auditor)->get(route('quality.coaching.follow-up', $sessionA->id))->assertForbidden();
});

it('permite al evaluador consultar pero no administrar coaching', function () {
    ['sessionA' => $sessionA] = coachingAuthFixture();

    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $this->actingAs($evaluator)->get(route('quality.coaching.index'))->assertOk();
    $this->actingAs($evaluator)->get(route('quality.coaching.create'))->assertForbidden();
    $this->actingAs($evaluator)->get(route('quality.coaching.show', $sessionA->id))->assertForbidden();
});

it('niega coaching a usuarios sin permisos', function () {
    ['sessionA' => $sessionA] = coachingAuthFixture();

    $this->actingAs(User::factory()->create())->get(route('quality.coaching.show', $sessionA->id))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('quality.coaching.index'))->assertForbidden();
});
