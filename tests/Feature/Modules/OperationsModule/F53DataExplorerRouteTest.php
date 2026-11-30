<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;

function f53ExplorerRouteFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F53-ER-A', 'name' => 'Unidad Explorer Ruta A', 'type' => 'unit',
    ]));

    $empA = Employee::factory()->create(['team_id' => null, 'is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(
        new AssignEmployeeToOrganizationalUnitDTO(employeeId: $empA->id, organizationalUnitId: $unitA->id, validFrom: '2026-01-01')
    );

    $scopedA = User::factory()->create(['is_active' => true]);
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedA->id, 'organizational_unit_id' => $unitA->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);
    $noPermission = User::factory()->create(['is_active' => true]);
    $global = User::factory()->create(['is_active' => true]);
    $global->assignRole('admin');

    return compact('unitA', 'empA', 'scopedA', 'noPermission', 'global');
}

it('F53-F1: sin analytics.view la pantalla de DataExplorer deniega el acceso', function () {
    $f = f53ExplorerRouteFixture();

    $this->actingAs($f['noPermission'])->get(route('operations.explorer'))->assertForbidden();
    $this->actingAs($f['scopedA'])->get(route('operations.explorer'))->assertForbidden();
});

it('F53-F2: con analytics.view el scope limitado conserva el acceso permitido', function () {
    $f = f53ExplorerRouteFixture();
    $f['scopedA']->givePermissionTo('analytics.view');

    $this->actingAs($f['scopedA'])->get(route('operations.explorer'))->assertOk();
});

it('F53-F3: con acceso global explícito se conserva el acceso autorizado', function () {
    $f = f53ExplorerRouteFixture();

    $this->actingAs($f['global'])->get(route('operations.explorer'))->assertOk();
});
