<?php

declare(strict_types=1);

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;

it('reports divergences in dry-run and exits failure', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();
    $employee = Employee::factory()->create();

    TeamMember::create([
        'employee_id' => $employee->id,
        'team_id' => $teamB->id,
        'is_active' => true,
        'joined_at' => now()->toDateString(),
    ]);
    $employee->update(['team_id' => $teamA->id]);

    $this->artisan('personnel:verify-team-membership')
        ->expectsOutputToContain('1 divergencia(s) detectadas')
        ->assertExitCode(1);

    expect($employee->refresh()->team_id)->toBe($teamA->id);
});

it('repairs divergences with --fix', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();
    $employee = Employee::factory()->create();

    TeamMember::create([
        'employee_id' => $employee->id,
        'team_id' => $teamB->id,
        'is_active' => true,
        'joined_at' => now()->toDateString(),
    ]);
    $employee->update(['team_id' => $teamA->id]);

    $this->artisan('personnel:verify-team-membership', ['--fix' => true])
        ->assertExitCode(0);

    $employee->refresh();

    expect($employee->team_id)->toBe($teamB->id)
        ->and($employee->currentTeamMember->team_id)->toBe($teamB->id)
        ->and(TeamMember::where('employee_id', $employee->id)->where('is_active', true)->count())->toBe(1);
});

it('exits success when there are no divergences', function () {
    $team = Team::factory()->create();
    $employee = Employee::factory()->create();

    TeamMember::create([
        'employee_id' => $employee->id,
        'team_id' => $team->id,
        'is_active' => true,
        'joined_at' => now()->toDateString(),
    ]);
    $employee->update(['team_id' => $team->id]);

    $this->artisan('personnel:verify-team-membership')
        ->expectsOutputToContain('Sin divergencias')
        ->assertExitCode(0);
});
