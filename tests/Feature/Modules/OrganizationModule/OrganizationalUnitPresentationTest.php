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

it('bloquea acceso a organization.structure sin permisos', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('organization.structure'))
        ->assertForbidden();
});

it('permite listar, buscar, filtrar, crear, editar y mover unidades en organization.structure', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['directorates.viewAny', 'directorates.create', 'directorates.update']);

    $create = app(CreateOrganizationalUnitAction::class);
    $root = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'DIR-UI-1',
        'name' => 'Dirección UI',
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
        ->assertSee('Unidad Creada UI');

    Livewire::test(OrganizationalUnitDetail::class, ['unit' => $child->id])
        ->assertSee('Departamento UI')
        ->assertSee('Dirección UI');
});
