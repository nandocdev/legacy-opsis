<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Actions\TransferEmployeeToTeamAction;
use App\Modules\PersonnelModule\DTOs\TransferEmployeeToTeamDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;

it('transfers an employee to a team syncing team_id and history', function () {
    $employee = Employee::factory()->create(['team_id' => null, 'parent_id' => null]);
    $team = Team::factory()->create();

    $membership = app(TransferEmployeeToTeamAction::class)->execute(
        TransferEmployeeToTeamDTO::fromArray([
            'employee_id' => $employee->id,
            'team_id' => $team->id,
        ])
    );

    expect($membership)->toBeInstanceOf(TeamMember::class)
        ->and($membership->team_id)->toBe($team->id)
        ->and($membership->employee_id)->toBe($employee->id)
        ->and($membership->is_active)->toBeTrue();

    $employee->refresh();

    expect($employee->team_id)->toBe($team->id)
        ->and($employee->currentTeamMember->team_id)->toBe($team->id);
});

it('closes the previous membership when moving between teams', function () {
    $employee = Employee::factory()->create();
    $oldTeam = Team::factory()->create();
    $newTeam = Team::factory()->create();

    TeamMember::create([
        'employee_id' => $employee->id,
        'team_id' => $oldTeam->id,
        'is_active' => true,
        'joined_at' => now()->subDays(5)->format('Y-m-d'),
    ]);
    $employee->update(['team_id' => $oldTeam->id]);

    app(TransferEmployeeToTeamAction::class)->execute(
        TransferEmployeeToTeamDTO::fromArray([
            'employee_id' => $employee->id,
            'team_id' => $newTeam->id,
        ])
    );

    $active = TeamMember::where('employee_id', $employee->id)
        ->where('is_active', true)
        ->get();

    expect($active)->toHaveCount(1)
        ->and($active->first()->team_id)->toBe($newTeam->id);

    expect(TeamMember::where('employee_id', $employee->id)
        ->where('team_id', $oldTeam->id)
        ->first()->is_active)->toBeFalse();

    expect($employee->refresh()->team_id)->toBe($newTeam->id);
});

it('is idempotent when the employee is already in the target team', function () {
    $employee = Employee::factory()->create();
    $team = Team::factory()->create();

    TeamMember::create([
        'employee_id' => $employee->id,
        'team_id' => $team->id,
        'is_active' => true,
        'joined_at' => now()->subDays(2)->format('Y-m-d'),
    ]);
    $employee->update(['team_id' => $team->id]);

    $membership = app(TransferEmployeeToTeamAction::class)->execute(
        TransferEmployeeToTeamDTO::fromArray([
            'employee_id' => $employee->id,
            'team_id' => $team->id,
        ])
    );

    expect($membership->is_active)->toBeTrue();

    expect(TeamMember::where('employee_id', $employee->id)->count())->toBe(1)
        ->and($employee->refresh()->team_id)->toBe($team->id);
});

it('unassigns the employee when teamId is null', function () {
    $employee = Employee::factory()->create();
    $team = Team::factory()->create();

    TeamMember::create([
        'employee_id' => $employee->id,
        'team_id' => $team->id,
        'is_active' => true,
        'joined_at' => now()->subDays(2)->format('Y-m-d'),
    ]);
    $employee->update(['team_id' => $team->id]);

    $result = app(TransferEmployeeToTeamAction::class)->execute(
        TransferEmployeeToTeamDTO::fromArray([
            'employee_id' => $employee->id,
            'team_id' => null,
        ])
    );

    expect($result)->toBeNull()
        ->and(TeamMember::where('employee_id', $employee->id)->where('is_active', true)->count())->toBe(0);

    $employee->refresh();

    expect($employee->team_id)->toBeNull()
        ->and($employee->parent_id)->toBeNull();
});

it('exposes validation rules with nullable team_id scoped to teams', function () {
    $rules = TransferEmployeeToTeamDTO::rules();

    expect($rules['team_id'])->toContain('nullable', 'integer', 'exists:teams,id')
        ->and($rules['employee_id'])->toContain('required', 'integer', 'exists:employees,id');
});

it('syncs parent_id with the team supervisor bridge', function () {
    $supervisorUser = User::factory()->create();
    $supervisor = Employee::factory()->create(['user_id' => $supervisorUser->id]);
    $team = Team::factory()->create(['supervisor_id' => $supervisorUser->id]);
    $employee = Employee::factory()->create(['team_id' => null, 'parent_id' => null]);

    app(TransferEmployeeToTeamAction::class)->execute(
        TransferEmployeeToTeamDTO::fromArray([
            'employee_id' => $employee->id,
            'team_id' => $team->id,
        ])
    );

    expect($employee->refresh()->parent_id)->toBe($supervisor->id);
});
