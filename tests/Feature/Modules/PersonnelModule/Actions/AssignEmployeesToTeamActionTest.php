<?php

declare(strict_types=1);

use App\Modules\PersonnelModule\Actions\AssignEmployeesToTeamAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeesToTeamDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;

it('bulk assigns employees syncing team_id and history', function () {
    $team = Team::factory()->create();
    $employees = Employee::factory()->count(3)->create(['team_id' => null, 'parent_id' => null]);

    app(AssignEmployeesToTeamAction::class)->assign(
        new AssignEmployeesToTeamDTO(
            teamId: $team->id,
            employeeIds: $employees->pluck('id')->all(),
        )
    );

    foreach ($employees as $employee) {
        $employee->refresh();

        expect($employee->team_id)->toBe($team->id)
            ->and($employee->currentTeamMember)->not->toBeNull()
            ->and($employee->currentTeamMember->team_id)->toBe($team->id)
            ->and(TeamMember::where('employee_id', $employee->id)->where('is_active', true)->count())->toBe(1);
    }
});

it('bulk unassigns employees clearing team_id and history', function () {
    $team = Team::factory()->create();
    $employees = Employee::factory()->count(2)->create();

    foreach ($employees as $employee) {
        TeamMember::create([
            'employee_id' => $employee->id,
            'team_id' => $team->id,
            'is_active' => true,
            'joined_at' => now()->subDays(2)->format('Y-m-d'),
        ]);
        $employee->update(['team_id' => $team->id]);
    }

    app(AssignEmployeesToTeamAction::class)->unassign(
        new AssignEmployeesToTeamDTO(
            teamId: $team->id,
            employeeIds: $employees->pluck('id')->all(),
        )
    );

    foreach ($employees as $employee) {
        $employee->refresh();

        expect($employee->team_id)->toBeNull()
            ->and($employee->parent_id)->toBeNull()
            ->and(TeamMember::where('employee_id', $employee->id)->where('is_active', true)->count())->toBe(0);
    }
});

it('bulk unassign skips employees whose active membership is in another team', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();
    $employee = Employee::factory()->create();

    TeamMember::create([
        'employee_id' => $employee->id,
        'team_id' => $teamB->id,
        'is_active' => true,
        'joined_at' => now()->subDay()->format('Y-m-d'),
    ]);
    $employee->update(['team_id' => $teamB->id]);

    app(AssignEmployeesToTeamAction::class)->unassign(
        new AssignEmployeesToTeamDTO(
            teamId: $teamA->id,
            employeeIds: [$employee->id],
        )
    );

    $employee->refresh();

    expect($employee->team_id)->toBe($teamB->id)
        ->and($employee->currentTeamMember->team_id)->toBe($teamB->id);
});

it('returns the processed count from bulk assign and unassign', function () {
    $team = Team::factory()->create();
    $employees = Employee::factory()->count(3)->create(['team_id' => null]);

    $assigned = app(AssignEmployeesToTeamAction::class)->assign(
        new AssignEmployeesToTeamDTO(
            teamId: $team->id,
            employeeIds: $employees->pluck('id')->all(),
        )
    );

    expect($assigned)->toBe(3);

    $unassigned = app(AssignEmployeesToTeamAction::class)->unassign(
        new AssignEmployeesToTeamDTO(
            teamId: $team->id,
            employeeIds: $employees->pluck('id')->all(),
        )
    );

    expect($unassigned)->toBe(3);
});

it('processes more than 100 ids in chunks', function () {
    $team = Team::factory()->create();
    $employees = Employee::factory()->count(105)->create(['team_id' => null]);

    $assigned = app(AssignEmployeesToTeamAction::class)->assign(
        new AssignEmployeesToTeamDTO(
            teamId: $team->id,
            employeeIds: $employees->pluck('id')->all(),
        )
    );

    expect($assigned)->toBe(105)
        ->and(TeamMember::where('team_id', $team->id)->where('is_active', true)->count())->toBe(105);
});
