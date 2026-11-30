<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Livewire\ManageScheduleExceptions;
use App\Modules\WfmModule\Livewire\MyTeam;
use App\Modules\WfmModule\Livewire\TeamDashboard;
use App\Modules\WfmModule\Models\AbsenceReasonCode;
use App\Modules\WfmModule\Models\ScheduleException;
use Livewire\Livewire;

function f52WfmFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-W-A', 'name' => 'Unidad WA', 'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-W-B', 'name' => 'Unidad WB', 'type' => 'unit',
    ]));

    $empA = Employee::factory()->create(['is_active' => true, 'first_name' => 'WfmA', 'last_name' => 'Uno']);
    $empB = Employee::factory()->create(['is_active' => true, 'first_name' => 'WfmB', 'last_name' => 'Dos']);
    foreach ([[$empA, $unitA], [$empB, $unitB]] as [$emp, $unit]) {
        app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $emp->id, organizationalUnitId: $unit->id, validFrom: '2026-01-01',
        ));
    }

    $chiefUser = User::factory()->create(['is_active' => true]);
    $chiefUser->assignRole('chief');
    $chiefEmp = Employee::factory()->create(['is_active' => true, 'user_id' => $chiefUser->id]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $chiefEmp->id, organizationalUnitId: $unitA->id, validFrom: '2026-01-01',
    ));
    UserOrganizationalScope::query()->create([
        'user_id' => $chiefUser->id, 'organizational_unit_id' => $unitA->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);

    $reason = AbsenceReasonCode::create([
        'name' => 'F52W', 'short_code' => 'F52', 'requires_attachment' => false,
        'is_excused' => true, 'color' => '#3b82f6',
    ]);
    $day = now()->startOfMonth()->addDays(2);
    ScheduleException::create([
        'employee_id' => $empA->id, 'absence_reason_code_id' => $reason->id,
        'start_at' => $day->copy()->setTime(8, 0), 'end_at' => $day->copy()->setTime(12, 0),
        'is_full_day' => false,
    ]);
    ScheduleException::create([
        'employee_id' => $empB->id, 'absence_reason_code_id' => $reason->id,
        'start_at' => $day->copy()->setTime(8, 0), 'end_at' => $day->copy()->setTime(12, 0),
        'is_full_day' => false,
    ]);

    return compact('unitA', 'unitB', 'empA', 'empB', 'chiefUser', 'chiefEmp');
}

it('C3-5: rol sin permiso global no impone equipo ajeno en MyTeam', function () {
    $f = f52WfmFixture();

    Livewire::actingAs($f['chiefUser'])
        ->test(MyTeam::class, ['selectedTeam' => $f['unitB']->id])
        ->assertSet('selectedTeam', $f['unitA']->id);
});

it('C3-6: rol sin permiso global solo ve excepciones de su ámbito', function () {
    $f = f52WfmFixture();

    Livewire::actingAs($f['chiefUser'])
        ->test(ManageScheduleExceptions::class)
        ->assertSee('WfmA')
        ->assertDontSee('WfmB');
});

it('C3-7: rol sin permiso global no impone teamId ajeno en TeamDashboard', function () {
    $f = f52WfmFixture();

    Livewire::actingAs($f['chiefUser'])
        ->test(TeamDashboard::class, ['teamId' => $f['unitB']->id])
        ->assertSet('teamId', $f['unitA']->id);
});
