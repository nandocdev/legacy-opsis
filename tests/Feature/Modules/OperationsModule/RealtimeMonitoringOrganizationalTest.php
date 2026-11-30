<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\OperationsModule\Livewire\RealtimeMonitoring;
use App\Modules\OrganizationModule\Actions\AssignOrganizationalUnitResponsibleAction;
use App\Modules\OrganizationModule\DTOs\AssignOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->unitA = OrganizationalUnit::query()->create([
        'code' => 'COOR-RT-01',
        'name' => 'Coordinación Tiempo Real A',
        'type' => OrganizationalUnitType::Unit,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->unitB = OrganizationalUnit::query()->create([
        'code' => 'COOR-RT-02',
        'name' => 'Coordinación Tiempo Real B',
        'type' => OrganizationalUnitType::Unit,
        'sort_order' => 2,
        'is_active' => true,
    ]);

    $this->position = Position::query()->firstOrCreate(
        ['id' => 1],
        ['name' => 'Operador', 'position_code' => 'OP-01', 'is_active' => true]
    );

    $this->coordinator = User::factory()->create();
    $this->coordinator->assignRole(Role::findByName('coordinator', 'web'));
    $this->coordinatorEmp = Employee::factory()->create([
        'user_id' => $this->coordinator->id,
        'position_id' => $this->position->id,
        'team_id' => null,
        'is_active' => true,
    ]);

    $this->agentA = Employee::factory()->create([
        'first_name' => 'Valeria',
        'last_name' => 'RealtimeA',
        'position_id' => $this->position->id,
        'team_id' => null,
        'is_active' => true,
    ]);

    $this->agentB = Employee::factory()->create([
        'first_name' => 'Diego',
        'last_name' => 'RealtimeB',
        'position_id' => $this->position->id,
        'team_id' => null,
        'is_active' => true,
    ]);

    app(AssignOrganizationalUnitResponsibleAction::class)->execute(
        new AssignOrganizationalUnitResponsibleDTO(
            unitId: $this->unitA->id,
            employeeId: $this->coordinatorEmp->id,
            validFrom: '2026-01-01',
        )
    );

    $assignUnit = app(AssignEmployeeToOrganizationalUnitAction::class);
    $assignUnit->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $this->agentA->id,
        'organizational_unit_id' => $this->unitA->id,
        'valid_from' => '2026-01-01',
    ]));
    $assignUnit->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $this->agentB->id,
        'organizational_unit_id' => $this->unitB->id,
        'valid_from' => '2026-01-01',
    ]));
});

it('filtra agentes visibles en RealtimeMonitoring según unidad organizacional y responsabilidad', function () {
    $this->actingAs($this->coordinator);

    Livewire::test(RealtimeMonitoring::class)
        ->assertSee('Valeria RealtimeA')
        ->assertSee('Coordinación Tiempo Real A')
        ->assertDontSee('Diego RealtimeB');
});

it('permite a un administrador filtrar por unidad organizacional en RealtimeMonitoring', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $this->actingAs($admin);

    Livewire::test(RealtimeMonitoring::class)
        ->set('teamId', $this->unitB->id)
        ->assertSee('Diego RealtimeB')
        ->assertDontSee('Valeria RealtimeA');
});
