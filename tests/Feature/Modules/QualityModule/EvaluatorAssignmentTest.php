<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Assignments\AssignEvaluatorToTeamAction;
use App\Modules\QualityModule\Actions\Assignments\ResolveEvaluatorTeamsAction;
use App\Modules\QualityModule\Enums\AssignmentStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Repositories\EloquentEvaluationRepository;

function assignmentFixture(): array
{
    $teamA = Team::factory()->create(['is_active' => true]);
    $teamB = Team::factory()->create(['is_active' => true]);

    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $employeeA = Employee::factory()->create(['team_id' => $teamA->id]);
    $employeeB = Employee::factory()->create(['team_id' => $teamB->id]);

    return [$teamA, $teamB, $evaluator, $employeeA, $employeeB];
}

function assignmentEvaluation(int $employeeId, int $evaluatorId, ?int $assignedTo = null): Evaluation
{
    return Evaluation::create([
        'employee_id' => $employeeId,
        'evaluator_id' => $evaluatorId,
        'assigned_to' => $assignedTo,
        'status' => 'in_progress',
    ]);
}

it('asigna un evaluador a un team por período', function () {
    [$teamA, , $evaluator] = assignmentFixture();

    $assignment = app(AssignEvaluatorToTeamAction::class)->execute(
        $evaluator->id,
        $teamA->id,
        now()->startOfMonth()->toDateString(),
        now()->endOfMonth()->toDateString(),
        10,
        $evaluator->id,
    );

    expect($assignment->status)->toBe(AssignmentStatus::Active)
        ->and((int) $assignment->team_id)->toBe((int) $teamA->id);
});

it('resuelve los teams vigentes del evaluador', function () {
    [$teamA, $teamB, $evaluator] = assignmentFixture();

    app(AssignEvaluatorToTeamAction::class)->execute(
        $evaluator->id, $teamA->id,
        now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString(),
    );

    $teams = app(ResolveEvaluatorTeamsAction::class)->execute($evaluator);

    expect($teams)->toContain((int) $teamA->id)
        ->and($teams)->not->toContain((int) $teamB->id);
});

it('la bandeja assigned_teams solo muestra equipos asignados', function () {
    [$teamA, $teamB, $evaluator, $employeeA, $employeeB] = assignmentFixture();

    app(AssignEvaluatorToTeamAction::class)->execute(
        $evaluator->id, $teamA->id,
        now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString(),
    );

    $visible = assignmentEvaluation($employeeA->id, $evaluator->id);
    $hidden = assignmentEvaluation($employeeB->id, $evaluator->id);

    $page = app(EloquentEvaluationRepository::class)->paginated(
        ['scope' => 'assigned_teams'], 'dteval', 'desc', $evaluator,
    );

    $ids = $page->getCollection()->pluck('id')->all();

    expect($ids)->toContain($visible->id)
        ->and($ids)->not->toContain($hidden->id);
});

it('assigned_to manda sobre un assignment vencido', function () {
    [$teamA, $teamB, $evaluator, $employeeA, $employeeB] = assignmentFixture();

    app(AssignEvaluatorToTeamAction::class)->execute(
        $evaluator->id, $teamA->id,
        now()->subMonths(2)->startOfMonth()->toDateString(),
        now()->subMonths(2)->endOfMonth()->toDateString(),
    );

    $kept = assignmentEvaluation($employeeB->id, $evaluator->id, $evaluator->id);

    $page = app(EloquentEvaluationRepository::class)->paginated(
        ['scope' => 'assigned_teams'], 'dteval', 'desc', $evaluator,
    );

    expect($page->getCollection()->pluck('id')->all())->toContain($kept->id);
});
