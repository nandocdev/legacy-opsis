<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OperationsModule\Livewire\AdvancedProductivityDashboard;
use App\Modules\OperationsModule\Livewire\ControlTower\ControlTowerDashboard;
use App\Modules\OperationsModule\Livewire\Dashboard;
use App\Modules\OperationsModule\Livewire\KpiDashboard;
use App\Modules\OperationsModule\Livewire\TeamPerformanceSummary;
use App\Modules\OperationsModule\Services\OperationsOrganizationalScopeService;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\Actions\TransferEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('F3.1-1: OperationsOrganizationalScopeService distingue usuario global, alcance limitado y usuario sin alcance', function () {
    Permission::firstOrCreate(['name' => 'operations.global', 'guard_name' => 'web']);

    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F31-UA',
        'name' => 'Unidad Ops A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F31-UB',
        'name' => 'Unidad Ops B',
        'type' => 'unit',
    ]));

    $empA = Employee::factory()->create(['is_active' => true]);
    $empB = Employee::factory()->create(['is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empA->id,
        organizationalUnitId: $unitA->id,
        validFrom: '2026-01-01',
    ));
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empB->id,
        organizationalUnitId: $unitB->id,
        validFrom: '2026-01-01',
    ));

    $globalUser = User::factory()->create(['is_active' => true]);
    $globalUser->givePermissionTo('operations.global');

    $scopedUser = User::factory()->create(['is_active' => true]);
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedUser->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => '2026-01-01',
    ]);

    $unscopedUser = User::factory()->create(['is_active' => true]);

    $service = app(OperationsOrganizationalScopeService::class);

    expect($service->resolveVisibleEmployeeIds((int) $globalUser->id, null, 'operations.global'))->toBeNull()
        ->and($service->resolveVisibleEmployeeIds((int) $scopedUser->id))->toBe([$empA->id])
        ->and($service->resolveVisibleEmployeeIds((int) $unscopedUser->id))->toBe([]);
});

it('F3.1-2: preserva atribución histórica asOfDate en OperationsOrganizationalScopeService tras transferencia', function () {
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F31-HIST-A',
        'name' => 'Unidad Hist A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F31-HIST-B',
        'name' => 'Unidad Hist B',
        'type' => 'unit',
    ]));

    $emp = Employee::factory()->create(['is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $emp->id,
        organizationalUnitId: $unitA->id,
        validFrom: '2026-01-01',
    ));
    app(TransferEmployeeAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $emp->id,
        organizationalUnitId: $unitB->id,
        validFrom: '2026-02-01',
        reason: 'Traslado F3.1',
    ));

    $userA = User::factory()->create(['is_active' => true]);
    UserOrganizationalScope::query()->create([
        'user_id' => $userA->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => '2026-01-01',
    ]);

    $service = app(OperationsOrganizationalScopeService::class);

    // En enero pertenecía a unitA; en febrero ya está en unitB
    expect($service->resolveVisibleEmployeeIds((int) $userA->id, null, null, '2026-01-15'))->toContain($emp->id)
        ->and($service->resolveVisibleEmployeeIds((int) $userA->id, null, null, '2026-02-15'))->not->toContain($emp->id);
});

it('F3.1-3: Dashboards de Operations aplican alcance organizacional y membresías operativas en team_members', function () {
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F31-DB-A',
        'name' => 'Unidad Dash A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F31-DB-B',
        'name' => 'Unidad Dash B',
        'type' => 'unit',
    ]));

    $teamA = Team::create(['name' => 'Team Ops F31 A', 'is_active' => true]);
    $teamB = Team::create(['name' => 'Team Ops F31 B', 'is_active' => true]);

    $empA = Employee::factory()->create(['team_id' => null, 'first_name' => 'AnaOpsA', 'is_active' => true]);
    $empB = Employee::factory()->create(['team_id' => null, 'first_name' => 'BetoOpsB', 'is_active' => true]);

    TeamMember::create(['team_id' => $teamA->id, 'employee_id' => $empA->id, 'joined_at' => now()->toDateString(), 'is_active' => true]);
    TeamMember::create(['team_id' => $teamB->id, 'employee_id' => $empB->id, 'joined_at' => now()->toDateString(), 'is_active' => true]);

    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empA->id,
        organizationalUnitId: $unitA->id,
        validFrom: now()->toDateString(),
    ));
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empB->id,
        organizationalUnitId: $unitB->id,
        validFrom: now()->toDateString(),
    ));

    $date = now()->toDateString();
    DB::table('agent_daily_metrics')->insert([
        ['employee_id' => $empA->id, 'metric_date' => $date, 'pwi_pct' => 95.0, 'calls_total' => 10, 'created_at' => now(), 'updated_at' => now()],
        ['employee_id' => $empB->id, 'metric_date' => $date, 'pwi_pct' => 88.0, 'calls_total' => 20, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $scopedUser = User::factory()->create(['is_active' => true]);
    $scopedEmp = Employee::factory()->create(['user_id' => $scopedUser->id, 'is_active' => true]);
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedUser->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($scopedUser);

    Livewire::test(Dashboard::class)->assertOk();
    Livewire::test(ControlTowerDashboard::class)->assertOk();
    Livewire::test(TeamPerformanceSummary::class)->assertOk();
    Livewire::test(KpiDashboard::class)->assertOk();
    Livewire::test(AdvancedProductivityDashboard::class)
        ->assertSee('AnaOpsA')
        ->assertDontSee('BetoOpsB');
});
