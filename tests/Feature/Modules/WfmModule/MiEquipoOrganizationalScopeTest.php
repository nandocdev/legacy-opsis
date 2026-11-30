<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Actions\AssignOrganizationalUnitResponsibleAction;
use App\Modules\OrganizationModule\DTOs\AssignOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Livewire\ManageScheduleExceptions;
use App\Modules\WfmModule\Livewire\MyTeam;
use App\Modules\WfmModule\Livewire\RequestManager;
use App\Modules\WfmModule\Livewire\TeamDashboard;
use App\Modules\WfmModule\Models\AbsenceReasonCode;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\ScheduleException;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->unit = OrganizationalUnit::query()->create([
        'code' => 'COOR-TEST-01',
        'name' => 'Coordinación Mi Equipo Test',
        'type' => OrganizationalUnitType::Unit,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->otherUnit = OrganizationalUnit::query()->create([
        'code' => 'COOR-TEST-02',
        'name' => 'Otra Coordinación Test',
        'type' => OrganizationalUnitType::Unit,
        'sort_order' => 2,
        'is_active' => true,
    ]);

    $this->supUser = User::factory()->create();
    $this->supUser->assignRole(Role::findByName('supervisor', 'web'));
    $this->supEmployee = Employee::factory()->create([
        'user_id' => $this->supUser->id,
        'team_id' => null,
        'is_active' => true,
    ]);

    $this->memberUser = User::factory()->create();
    $this->memberEmployee = Employee::factory()->create([
        'user_id' => $this->memberUser->id,
        'first_name' => 'Mateo',
        'last_name' => 'OrgMiembro',
        'team_id' => null,
        'is_active' => true,
    ]);

    $this->otherUser = User::factory()->create();
    $this->otherEmployee = Employee::factory()->create([
        'user_id' => $this->otherUser->id,
        'first_name' => 'Lucas',
        'last_name' => 'Ajeno',
        'team_id' => null,
        'is_active' => true,
    ]);

    app(AssignOrganizationalUnitResponsibleAction::class)->execute(
        new AssignOrganizationalUnitResponsibleDTO(
            unitId: $this->unit->id,
            employeeId: $this->supEmployee->id,
            validFrom: '2026-01-01',
        )
    );

    $assignUnit = app(AssignEmployeeToOrganizationalUnitAction::class);
    $assignUnit->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $this->supEmployee->id,
        'organizational_unit_id' => $this->unit->id,
        'valid_from' => '2026-01-01',
    ]));
    $assignUnit->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $this->memberEmployee->id,
        'organizational_unit_id' => $this->unit->id,
        'valid_from' => '2026-01-01',
    ]));
    $assignUnit->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $this->otherEmployee->id,
        'organizational_unit_id' => $this->otherUnit->id,
        'valid_from' => '2026-01-01',
    ]));
});

it('muestra en TeamDashboard y MyTeam los colaboradores de la unidad organizacional asignada', function () {
    $this->actingAs($this->supUser);

    Livewire::test(TeamDashboard::class)
        ->assertSet('teamId', $this->unit->id)
        ->assertSee('Mateo OrgMiembro')
        ->assertDontSee('Lucas Ajeno');

    Livewire::test(MyTeam::class)
        ->assertSet('selectedTeam', $this->unit->id)
        ->assertSee('Mateo OrgMiembro')
        ->assertDontSee('Lucas Ajeno');
});

it('filtra RequestManager y ManageScheduleExceptions por unidad organizacional', function () {
    $reason = AbsenceReasonCode::query()->firstOrCreate(
        ['short_code' => 'MED'],
        ['name' => 'Médico', 'is_excused' => true, 'requires_attachment' => false]
    );

    LeaveRequest::query()->create([
        'employee_id' => $this->memberEmployee->id,
        'type' => 'medical',
        'absence_reason_code_id' => $reason->id,
        'start_time' => now()->addDay(),
        'end_time' => now()->addDays(2),
        'minutes' => 480,
        'status' => 'pending',
        'reason' => 'Cita médica miembro unidad',
    ]);

    LeaveRequest::query()->create([
        'employee_id' => $this->otherEmployee->id,
        'type' => 'medical',
        'absence_reason_code_id' => $reason->id,
        'start_time' => now()->addDay(),
        'end_time' => now()->addDays(2),
        'minutes' => 480,
        'status' => 'pending',
        'reason' => 'Cita médica ajeno',
    ]);

    ScheduleException::query()->create([
        'employee_id' => $this->memberEmployee->id,
        'absence_reason_code_id' => $reason->id,
        'start_at' => now()->startOfDay(),
        'end_at' => now()->endOfDay(),
        'is_full_day' => true,
        'created_by' => $this->supUser->id,
    ]);

    ScheduleException::query()->create([
        'employee_id' => $this->otherEmployee->id,
        'absence_reason_code_id' => $reason->id,
        'start_at' => now()->startOfDay(),
        'end_at' => now()->endOfDay(),
        'is_full_day' => true,
        'created_by' => $this->supUser->id,
    ]);

    $this->actingAs($this->supUser);

    Livewire::test(RequestManager::class)
        ->assertSee('Mateo OrgMiembro')
        ->assertDontSee('Lucas Ajeno');

    Livewire::test(ManageScheduleExceptions::class)
        ->assertSee('Mateo OrgMiembro')
        ->assertDontSee('Lucas Ajeno');
});
