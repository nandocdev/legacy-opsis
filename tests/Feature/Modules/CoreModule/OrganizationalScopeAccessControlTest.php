<?php

declare(strict_types=1);

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Actions\GrantOrganizationalScopeAction;
use App\Modules\CoreModule\Actions\RevokeOrganizationalScopeAction;
use App\Modules\CoreModule\Actions\UpdateOrganizationalScopeAction;
use App\Modules\CoreModule\DTOs\GrantOrganizationalScopeDTO;
use App\Modules\CoreModule\DTOs\UpdateOrganizationalScopeDTO;
use App\Modules\CoreModule\Exceptions\OrganizationalScopeException;
use App\Modules\CoreModule\Livewire\Admin\ManageOrganizationalScopes;
use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Livewire\ManageOrganizationalAssignments;
use App\Modules\PersonnelModule\Models\Employee;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('gestiona persistencia, vigencia, modificacion, revocacion y constraints PostgreSQL de scopes', function () {
    $createUnit = app(CreateOrganizationalUnitAction::class);
    $unit = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'AC-U1',
        'name' => 'Unidad Scope 1',
        'type' => 'unit',
    ]));
    $inactiveUnit = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'AC-U2',
        'name' => 'Unidad Inactiva',
        'type' => 'unit',
        'is_active' => false,
    ]));

    $user = User::factory()->create(['is_active' => true]);
    $admin = User::factory()->create(['is_active' => true]);
    $grant = app(GrantOrganizationalScopeAction::class);
    $update = app(UpdateOrganizationalScopeAction::class);
    $revoke = app(RevokeOrganizationalScopeAction::class);

    // Unidad inexistente e inactiva
    expect(fn () => $grant->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $user->id,
        'organizational_unit_id' => 999999,
        'valid_from' => '2026-01-01',
    ])))->toThrow(OrganizationalScopeException::class);

    expect(fn () => $grant->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $user->id,
        'organizational_unit_id' => $inactiveUnit->id,
        'valid_from' => '2026-01-01',
    ])))->toThrow(OrganizationalScopeException::class);

    // Vigencia inválida en Action y en PostgreSQL CHECK
    expect(fn () => $grant->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $user->id,
        'organizational_unit_id' => $unit->id,
        'valid_from' => '2026-05-10',
        'valid_until' => '2026-05-01',
    ])))->toThrow(OrganizationalScopeException::class);

    expect(fn () => DB::transaction(fn () => UserOrganizationalScope::query()->create([
        'user_id' => $user->id,
        'organizational_unit_id' => $unit->id,
        'include_descendants' => false,
        'valid_from' => '2026-05-10',
        'valid_until' => '2026-05-01',
    ])))->toThrow(QueryException::class);

    // Concesión válida + modificación + revocación + registro de auditoría
    $scope = $grant->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $user->id,
        'organizational_unit_id' => $unit->id,
        'include_descendants' => false,
        'valid_from' => '2026-01-01',
        'granted_by' => $admin->id,
        'reason' => 'Acceso inicial',
    ]));

    $updated = $update->execute($scope->id, UpdateOrganizationalScopeDTO::fromArray([
        'include_descendants' => true,
        'valid_from' => '2026-01-01',
        'valid_until' => '2026-12-31',
        'reason' => 'Ampliado a descendientes',
    ]));
    expect($updated->include_descendants)->toBeTrue();

    $revoked = $revoke->execute($scope->id, $admin->id, 'Fin de asignación');
    expect($revoked->revoked_at)->not->toBeNull();

    expect(fn () => $update->execute($scope->id, UpdateOrganizationalScopeDTO::fromArray([
        'include_descendants' => false,
        'valid_from' => '2026-01-01',
    ])))->toThrow(OrganizationalScopeException::class);

    expect(AuditLog::query()->where('entity_type', UserOrganizationalScope::class)->where('entity_id', (string) $scope->id)->count())
        ->toBeGreaterThanOrEqual(3);
});

it('resuelve scopes directos, jerarquicos, multiples, vigencia, usuarios sin empleado y acceso global', function () {
    $createUnit = app(CreateOrganizationalUnitAction::class);
    $root = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'RES-ROOT',
        'name' => 'Dirección Raíz',
        'type' => 'directorate',
    ]));
    $deptA = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $root->id,
        'code' => 'RES-DEPA',
        'name' => 'Departamento A',
        'type' => 'department',
    ]));
    $unitA1 = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $deptA->id,
        'code' => 'RES-UNIA1',
        'name' => 'Unidad A1',
        'type' => 'unit',
    ]));
    $deptB = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $root->id,
        'code' => 'RES-DEPB',
        'name' => 'Departamento B',
        'type' => 'department',
    ]));

    $grant = app(GrantOrganizationalScopeAction::class);
    $resolver = app(OrganizationalScopeQueryInterface::class);

    // Usuario sin Employee asociado y sin scopes -> denegación por defecto
    $userNoEmp = User::factory()->create(['is_active' => true]);
    expect($userNoEmp->employee)->toBeNull()
        ->and($resolver->getAccessibleUnitIds($userNoEmp->id))->toBe([])
        ->and($resolver->hasAccessToUnit($userNoEmp->id, $root->id))->toBeFalse();

    // Scope directo en root + jerárquico en deptA (sin duplicados, sin deptB)
    $grant->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $userNoEmp->id,
        'organizational_unit_id' => $root->id,
        'include_descendants' => false,
        'valid_from' => '2026-01-01',
    ]));
    $grant->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $userNoEmp->id,
        'organizational_unit_id' => $deptA->id,
        'include_descendants' => true,
        'valid_from' => '2026-01-01',
    ]));

    // Scope expirado y futuro sobre deptB no deben conceder acceso hoy
    $grant->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $userNoEmp->id,
        'organizational_unit_id' => $deptB->id,
        'include_descendants' => true,
        'valid_from' => '2020-01-01',
        'valid_until' => '2020-12-31',
    ]));
    $grant->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $userNoEmp->id,
        'organizational_unit_id' => $deptB->id,
        'include_descendants' => true,
        'valid_from' => '2099-01-01',
    ]));

    $accessible = $resolver->getAccessibleUnitIds($userNoEmp->id, null, '2026-06-01');
    expect($accessible)->toHaveCount(3)
        ->toContain($root->id, $deptA->id, $unitA1->id)
        ->not->toContain($deptB->id);

    // Usuario inactivo o soft-deleted pierde acceso incluso con scopes
    $userNoEmp->update(['is_active' => false]);
    expect($resolver->hasAccessToUnit($userNoEmp->id, $root->id, null, '2026-06-01'))->toBeFalse();
    $userNoEmp->update(['is_active' => true]);
    $userNoEmp->delete();
    expect($resolver->hasAccessToUnit($userNoEmp->id, $root->id, null, '2026-06-01'))->toBeFalse();

    // Usuario con rol admin tiene acceso global explícito
    $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $adminUser = User::factory()->create(['is_active' => true]);
    $adminUser->assignRole($adminRole);
    expect($resolver->hasGlobalAccess($adminUser->id))->toBeTrue()
        ->and($resolver->hasAccessToUnit($adminUser->id, $deptB->id))->toBeTrue();
});

it('filtra queries de empleados, protege policies y bloquea transferencias fuera de scope', function () {
    foreach (['employees.view', 'employees.view.others', 'employees.edit.others'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $createUnit = app(CreateOrganizationalUnitAction::class);
    $unitA = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'FLT-A',
        'name' => 'Unidad A',
        'type' => 'unit',
    ]));
    $unitB = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'FLT-B',
        'name' => 'Unidad B',
        'type' => 'unit',
    ]));

    $empA = Employee::factory()->create(['first_name' => 'Alicia', 'is_active' => true]);
    $empB = Employee::factory()->create(['first_name' => 'Bernardo', 'is_active' => true]);

    $assign = app(AssignEmployeeToOrganizationalUnitAction::class);
    $assign->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $empA->id,
        'organizational_unit_id' => $unitA->id,
        'valid_from' => '2026-01-01',
    ]));
    $assign->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $empB->id,
        'organizational_unit_id' => $unitB->id,
        'valid_from' => '2026-01-01',
    ]));

    $manager = User::factory()->create(['is_active' => true]);
    $manager->givePermissionTo(['employees.view', 'employees.view.others', 'employees.edit.others']);

    $directory = app(EmployeeDirectoryQueryInterface::class);

    // Con permiso pero SIN scope -> no ve nada
    expect($directory->searchScoped($manager->id))->toBe([])
        ->and($directory->findScoped($manager->id, $empA->id))->toBeNull()
        ->and($manager->can('view', $empA))->toBeFalse();

    // Con scope en unitA -> ve y edita empA, NO empB, y no puede ampliar filtro hacia unitB
    app(GrantOrganizationalScopeAction::class)->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $manager->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => '2026-01-01',
    ]));

    $scopedList = $directory->searchScoped($manager->id);
    expect(array_column($scopedList, 'id'))->toBe([$empA->id])
        ->and($directory->searchScoped($manager->id, null, $unitB->id))->toBe([])
        ->and($directory->findScoped($manager->id, $empB->id))->toBeNull()
        ->and($manager->can('view', $empA))->toBeTrue()
        ->and($manager->can('view', $empB))->toBeFalse()
        ->and($manager->can('update', $empA))->toBeTrue()
        ->and($manager->can('update', $empB))->toBeFalse();

    // Livewire ManageOrganizationalAssignments bloquea transferencia hacia unitB (fuera de scope destino)
    Livewire::actingAs($manager)
        ->test(ManageOrganizationalAssignments::class)
        ->call('selectEmployee', $empA->id)
        ->set('targetUnitId', $unitB->id)
        ->set('validFrom', '2026-06-01')
        ->call('transfer')
        ->assertForbidden();
});

it('protege ruta e interfaz administrativa de scopes y permite conceder, editar y revocar', function () {
    $this->get(route('admin.organizational-scopes'))->assertRedirect(route('login'));

    $plainUser = User::factory()->create(['is_active' => true]);
    $this->actingAs($plainUser)
        ->get(route('admin.organizational-scopes'))
        ->assertForbidden();

    foreach (['roles.view', 'roles.edit'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $admin = User::factory()->create(['is_active' => true]);
    $admin->givePermissionTo(['roles.view', 'roles.edit']);
    $targetUser = User::factory()->create(['is_active' => true]);

    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'UI-SCP-1',
        'name' => 'Unidad Admin Scope',
        'type' => 'unit',
    ]));

    $this->actingAs($admin)
        ->get(route('admin.organizational-scopes'))
        ->assertOk();

    Livewire::actingAs($admin)
        ->test(ManageOrganizationalScopes::class)
        ->call('selectUser', $targetUser->id)
        ->set('organizationalUnitId', $unit->id)
        ->set('includeDescendants', true)
        ->set('validFrom', '2026-01-01')
        ->set('reason', 'Concesión UI')
        ->call('saveScope')
        ->assertHasNoErrors()
        ->assertSee('Unidad Admin Scope');

    $scope = UserOrganizationalScope::query()->where('user_id', $targetUser->id)->first();
    expect($scope)->not->toBeNull();

    Livewire::actingAs($admin)
        ->test(ManageOrganizationalScopes::class)
        ->call('selectUser', $targetUser->id)
        ->call('revokeScope', $scope->id);

    expect($scope->fresh()?->revoked_at)->not->toBeNull();
});
