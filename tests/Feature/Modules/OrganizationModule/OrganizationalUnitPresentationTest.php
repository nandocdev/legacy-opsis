<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Livewire\OrganizationalUnitDetail;
use App\Modules\OrganizationModule\Livewire\OrganizationStructure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach ([
        'directorates.viewAny',
        'directorates.create',
        'directorates.update',
    ] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
});

it('redirige a login si el usuario no esta autenticado', function () {
    $this->get(route('organization.structure'))
        ->assertRedirect(route('login'));
});

it('bloquea acceso a organization.structure sin permisos', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('organization.structure'))
        ->assertForbidden();
});

it('permite listar, buscar, filtrar, crear, editar, mover y cambiar estado en organization.structure', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['directorates.viewAny', 'directorates.create', 'directorates.update']);

    $create = app(CreateOrganizationalUnitAction::class);
    $root = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'DIR-UI-1',
        'name' => 'Dirección UI',
        'type' => 'directorate',
    ]));
    $rootB = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'DIR-UI-2',
        'name' => 'Dirección UI Dos',
        'type' => 'directorate',
    ]));
    $child = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $root->id,
        'code' => 'DEP-UI-1',
        'name' => 'Departamento UI',
        'type' => 'department',
    ]));

    $this->actingAs($user);

    Livewire::test(OrganizationStructure::class)
        ->assertSee('Dirección UI')
        ->assertSee('Departamento UI')
        ->set('search', 'DEP-UI-1')
        ->assertSee('Departamento UI')
        ->set('search', '')
        ->set('typeFilter', 'directorate')
        ->assertSee('Dirección UI')
        ->set('typeFilter', '')
        ->call('openCreateModal', $root->id)
        ->set('form.code', 'UNI-UI-NEW')
        ->set('form.name', 'Unidad Creada UI')
        ->set('form.type', 'unit')
        ->call('saveUnit')
        ->assertHasNoErrors()
        ->assertSee('Unidad Creada UI')
        ->call('openEditModal', $child->id)
        ->set('form.name', 'Departamento UI Editado')
        ->call('saveUnit')
        ->assertHasNoErrors()
        ->assertSee('Departamento UI Editado')
        ->call('openMoveModal', $child->id)
        ->set('targetParentId', $rootB->id)
        ->call('confirmMove')
        ->call('deactivateUnit', $child->id)
        ->call('activateUnit', $child->id);

    expect($child->fresh()?->parent_id)->toBe($rootB->id)
        ->and($child->fresh()?->is_active)->toBeTrue();

    Livewire::test(OrganizationalUnitDetail::class, ['unit' => $child->id])
        ->assertSee('Departamento UI Editado')
        ->assertSee('Dirección UI Dos');

    $this->get(route('organization.unit-detail', ['unit' => 9999999]))
        ->assertNotFound();
});
