<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Policies\FeedbackPolicy;
use Illuminate\Support\Facades\Gate;

function qualityPolicyFixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_POLICY_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $team = Team::create(['name' => 'Team '.uniqid(), 'is_active' => true]);
    $otherTeam = Team::create(['name' => 'Other '.uniqid(), 'is_active' => true]);

    $agentUser = User::factory()->create();
    $agent = Employee::factory()->create([
        'user_id' => $agentUser->id,
        'team_id' => $team->id,
    ]);

    $outsiderAgent = Employee::factory()->create(['team_id' => $otherTeam->id]);

    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $evaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $agent->id,
        'evaluator_id' => $evaluator->id,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 80,
        'status' => 'completed',
    ]);

    return compact('queue', 'team', 'otherTeam', 'agentUser', 'agent', 'outsiderAgent', 'evaluator', 'evaluation');
}

it('permite al administrador ver cualquier evaluacion', function () {
    ['evaluation' => $evaluation] = qualityPolicyFixture();

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    expect(Gate::forUser($admin)->allows('view', $evaluation))->toBeTrue();
});

it('permite al evaluador ver las evaluaciones que realizo', function () {
    ['evaluation' => $evaluation, 'evaluator' => $evaluator] = qualityPolicyFixture();

    expect(Gate::forUser($evaluator)->allows('view', $evaluation))->toBeTrue();
});

it('permite al agente ver su propia evaluacion', function () {
    ['evaluation' => $evaluation, 'agentUser' => $agentUser] = qualityPolicyFixture();

    expect(Gate::forUser($agentUser)->allows('view', $evaluation))->toBeTrue();
});

it('permite al supervisor ver evaluaciones de su equipo', function () {
    ['evaluation' => $evaluation, 'team' => $team] = qualityPolicyFixture();

    $supervisor = User::factory()->create();
    $supervisor->assignRole(Role::findByName('supervisor', 'web'));
    $team->update(['supervisor_id' => $supervisor->id]);

    expect(Gate::forUser($supervisor)->allows('view', $evaluation))->toBeTrue();
});

it('niega el acceso a un usuario con permiso pero sin relacion con el empleado', function () {
    ['evaluation' => $evaluation] = qualityPolicyFixture();

    $stranger = User::factory()->create();
    $stranger->givePermissionTo('quality.evaluations.view');

    expect(Gate::forUser($stranger)->allows('view', $evaluation))->toBeFalse();
});

it('exige evaluacion completada para registrar feedback', function () {
    ['evaluation' => $evaluation] = qualityPolicyFixture();

    $user = User::factory()->create();
    $user->givePermissionTo('quality.feedback.create');

    $policy = new FeedbackPolicy;

    expect($policy->create($user, $evaluation))->toBeTrue();

    $evaluation->update(['status' => 'voided']);

    expect($policy->create($user, $evaluation))->toBeFalse();
});
