<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Personnel;

use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\CheckNepotismAction;
use App\Modules\PersonnelModule\Actions\TransferEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\KinshipDeclaration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CssrhNepotismTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_blocks_transfer_to_unit_with_relative(): void
    {
        $unit = OrganizationalUnit::create([
            'code' => 'U1', 'name' => 'Unidad 1', 'type' => OrganizationalUnitType::Directorate, 'is_active' => true,
        ]);
        $a = Employee::factory()->create();
        $b = Employee::factory()->create();

        // B ya asignado a unidad 1.
        app(TransferEmployeeAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $b->id, organizationalUnitId: $unit->id, validFrom: '2026-01-01', assignedBy: null, reason: 'seed'
        ));

        KinshipDeclaration::create([
            'declarant_employee_id' => $a->id,
            'related_employee_id' => $b->id,
            'relationship_type' => 'consanguinidad',
            'degree' => 2,
        ]);

        $this->expectException(PersonnelDomainException::class);
        app(TransferEmployeeAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $a->id, organizationalUnitId: $unit->id, validFrom: '2026-02-01', assignedBy: null, reason: 'x'
        ));
    }

    public function test_it_blocks_supervisor_approval_with_impediment(): void
    {
        $boss = Employee::factory()->create();
        $sub = Employee::factory()->create();

        KinshipDeclaration::create([
            'declarant_employee_id' => $boss->id,
            'related_employee_id' => $sub->id,
            'relationship_type' => 'afinidad',
            'degree' => 2,
        ]);

        $this->assertTrue(app(CheckNepotismAction::class)->approverHasImpediment($boss->id, $sub->id));

        $this->expectException(PersonnelDomainException::class);
        app(AssignEmployeeSupervisorAction::class)->execute(new AssignEmployeeSupervisorDTO(
            employeeId: $sub->id, supervisorEmployeeId: $boss->id, validFrom: '2026-01-01', assignedBy: null
        ));
    }
}
