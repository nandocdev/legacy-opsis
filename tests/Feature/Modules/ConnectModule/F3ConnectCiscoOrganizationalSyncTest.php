<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Actions\GetGeneralDashboardDataAction;
use App\Modules\ConnectModule\Actions\SyncCiscoTeamsWithOrganizationalUnitsAction;
use App\Modules\ConnectModule\Actions\SyncFinesseAgentStatesAction;
use App\Modules\ConnectModule\Jobs\CiscoSync;
use App\Modules\ConnectModule\Models\ConnectOrganizationalUnitMapping;
use App\Modules\ConnectModule\Services\OperatingWindowService;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\Actions\SyncEmployeeDataWithCiscoAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Shared\Infrastructure\Cisco\CiscoFinesseClient;

it('F3.2-1: CiscoSync ejecuta SyncCiscoTeamsWithOrganizationalUnitsAction de forma idempotente sin reactivar unidades inactivas ni alterar adscripciones', function () {
    $activeUnit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F32-UA',
        'name' => 'Unidad Cisco Activa',
        'type' => 'unit',
        'is_active' => true,
    ]));
    $inactiveUnit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F32-UI',
        'name' => 'Unidad Cisco Inactiva',
        'type' => 'unit',
        'is_active' => false,
    ]));

    $team = Team::create([
        'name' => 'Cisco Team 101',
        'cisco_team_id' => '101',
        'is_active' => true,
    ]);

    $supervisor = Employee::factory()->create(['is_active' => true]);
    $agent = Employee::factory()->create([
        'username' => 'agent101',
        'cisco_username' => 'agent101',
        'first_name' => 'Old',
        'last_name' => 'Name',
        'is_active' => true,
    ]);

    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $agent->id,
        organizationalUnitId: $activeUnit->id,
        validFrom: '2026-01-01',
    ));
    app(AssignEmployeeSupervisorAction::class)->execute(new AssignEmployeeSupervisorDTO(
        employeeId: $agent->id,
        supervisorEmployeeId: $supervisor->id,
        validFrom: '2026-01-01',
    ));

    // Pre-mapear equipo 101 a unidad inactiva y verificar que no se reactiva ni se borra
    $existingMapping = ConnectOrganizationalUnitMapping::create([
        'external_source' => 'cisco_finesse',
        'external_team_id' => '101',
        'external_team_name' => 'Cisco Team 101',
        'organizational_unit_id' => $inactiveUnit->id,
        'sync_status' => 'inactive_unit',
        'is_active' => true,
    ]);

    $finesseMock = Mockery::mock(CiscoFinesseClient::class);
    $finesseMock->shouldReceive('getTeams')->andReturn([
        ['id' => '101', 'name' => 'Cisco Team 101'],
        ['id' => '102', 'name' => 'Cisco Team 102'],
    ]);
    $finesseMock->shouldReceive('getAllUsers')->andReturn([
        'User' => [
            [
                'loginId' => 'agent101',
                'firstName' => 'New',
                'lastName' => 'Agent',
                'teamId' => '101',
            ],
        ],
    ]);
    $this->app->instance(CiscoFinesseClient::class, $finesseMock);

    $this->travelTo(now()->nextWeekday()->setTime(10, 0));
    $operatingWindow = app(OperatingWindowService::class);

    $syncStates = Mockery::mock(SyncFinesseAgentStatesAction::class);
    $syncStates->shouldReceive('execute')->andReturn(['success' => 1, 'error' => 0]);

    $job = new CiscoSync(syncMasterData: true);

    // Ejecutar dos veces (idempotencia)
    $job->handle(
        $finesseMock,
        $syncStates,
        app(SyncEmployeeDataWithCiscoAction::class),
        $operatingWindow,
        app(SyncCiscoTeamsWithOrganizationalUnitsAction::class),
    );
    $job->handle(
        $finesseMock,
        $syncStates,
        app(SyncEmployeeDataWithCiscoAction::class),
        $operatingWindow,
        app(SyncCiscoTeamsWithOrganizationalUnitsAction::class),
    );

    expect(ConnectOrganizationalUnitMapping::count())->toBe(2)
        ->and(ConnectOrganizationalUnitMapping::where('external_team_id', '101')->first()->organizational_unit_id)->toBe($inactiveUnit->id)
        ->and($inactiveUnit->fresh()->is_active)->toBeFalse();

    // Membresía operativa en team_members actualizada sin alterar adscripción ni supervisión institucional
    expect(TeamMember::where('employee_id', $agent->id)->where('team_id', $team->id)->where('is_active', true)->exists())->toBeTrue()
        ->and($agent->fresh()->currentOrganizationalAssignment?->organizational_unit_id)->toBe($activeUnit->id)
        ->and($agent->fresh()->currentSupervisor?->supervisor_employee_id)->toBe($supervisor->id);
});

it('F3.2-2: GetGeneralDashboardDataAction resuelve alcance vía OrganizationalScopeQueryInterface y EmployeeSupervisorQueryInterface', function () {
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F32-DASH-A',
        'name' => 'Unidad Connect A',
        'type' => 'unit',
    ]));

    $managerUser = User::factory()->create(['is_active' => true]);
    $manager = Employee::factory()->create(['user_id' => $managerUser->id, 'is_active' => true]);
    $unitAgent = Employee::factory()->create(['is_active' => true]);

    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $unitAgent->id,
        organizationalUnitId: $unitA->id,
        validFrom: now()->toDateString(),
    ));
    UserOrganizationalScope::query()->create([
        'user_id' => $managerUser->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($managerUser);

    $allowedIds = app(GetGeneralDashboardDataAction::class)->getAllowedEmployeeIds($manager);

    expect($allowedIds)->toContain($manager->id)
        ->and($allowedIds)->toContain($unitAgent->id);
});
