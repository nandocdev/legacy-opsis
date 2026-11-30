<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\OperationsModule\Services\OperationsOrganizationalScopeService;
use App\Modules\OrganizationModule\Actions\AssignOrganizationalUnitResponsibleAction;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\AssignOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;

it('C2: divergencia documentada entre WFM y Operations para descendientes del responsable', function () {
    $parent = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-PAR', 'name' => 'Unidad Padre', 'type' => 'unit',
    ]));
    $child = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-CHI', 'name' => 'Unidad Hija', 'type' => 'unit', 'parent_id' => $parent->id,
    ]));

    $respUser = User::factory()->create(['is_active' => true]);
    $respEmp = Employee::factory()->create(['is_active' => true, 'user_id' => $respUser->id]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $respEmp->id, organizationalUnitId: $parent->id, validFrom: '2026-01-01',
    ));
    app(AssignOrganizationalUnitResponsibleAction::class)->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $parent->id, employeeId: $respEmp->id, validFrom: '2026-01-01',
    ));

    $wfmUnits = app(WfmOrganizationalScopeService::class)
        ->resolveVisibleUnitIds((int) $respUser->id, (int) $respEmp->id);
    $opsUnits = app(OperationsOrganizationalScopeService::class)
        ->resolveVisibleUnitIds((int) $respUser->id, (int) $respEmp->id);

    // Estado vigente (F5.2.1): WFM incluye descendientes del responsable,
    // Operations solo la unidad directa (coherente con ADR-005).
    expect($wfmUnits)->toContain($parent->id, $child->id);
    expect($opsUnits)->toContain($parent->id)
        ->and($opsUnits)->not->toContain($child->id);
});
