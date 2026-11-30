<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Livewire\OrganizationalUnitDetail;
use App\Modules\OrganizationModule\Livewire\OrganizationStructure;
use App\Modules\OrganizationModule\Queries\GetOrganizationalTreeQuery;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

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

it('muestra miembros directos e indirectos por unidad en el árbol', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['directorates.viewAny', 'directorates.create', 'directorates.update']);

    $create = app(CreateOrganizationalUnitAction::class);
    $root = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'DIR-MC-1', 'name' => 'Dirección MC', 'type' => 'directorate',
    ]));
    $child = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $root->id, 'code' => 'DEP-MC-1', 'name' => 'Departamento MC', 'type' => 'department',
    ]));

    $empRoot = Employee::factory()->create(['is_active' => true]);
    $empChild = Employee::factory()->create(['is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(
        new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $empRoot->id, organizationalUnitId: $root->id, validFrom: '2026-01-01',
        )
    );
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(
        new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $empChild->id, organizationalUnitId: $child->id, validFrom: '2026-01-01',
        )
    );

    $counts = Livewire::actingAs($user)->test(OrganizationStructure::class)->viewData('memberCounts');

    expect($counts[$child->id])->toBe(['direct' => 1, 'total' => 0])
        ->and($counts[$root->id])->toBe(['direct' => 1, 'total' => 1]);
});

it('exporta la estructura a CSV con cabecera y filas por unidad', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['directorates.viewAny']);

    $create = app(CreateOrganizationalUnitAction::class);
    $root = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'DIR-CSV-1', 'name' => 'Dirección CSV', 'type' => 'directorate',
    ]));

    Auth::login($user);
    try {
        $response = app(OrganizationStructure::class)->exportCsv(app(GetOrganizationalTreeQuery::class));
    } finally {
        Auth::logout();
    }

    expect($response->getStatusCode())->toBe(200);

    ob_start();
    $response->sendContent();
    $csv = (string) ob_get_clean();

    $lines = array_values(array_filter(explode("\n", trim($csv))));

    expect($lines[0])->toContain('code', 'parent_code', 'name')
        ->and(implode("\n", $lines))->toContain('DIR-CSV-1');
    expect($root)->not->toBeNull();
});

it('importa unidades nuevas y actualiza existentes desde CSV', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['directorates.viewAny', 'directorates.create', 'directorates.update']);

    $create = app(CreateOrganizationalUnitAction::class);
    $root = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'DIR-CSV-2', 'name' => 'Dirección CSV Dos', 'type' => 'directorate',
    ]));

    $csv = "code,parent_code,name,acronym,type,sort_order,description,is_active\n";
    $csv .= "DEP-CSV-1,DIR-CSV-2,Departamento CSV,DC,department,1,Importado,1\n";
    $csv .= "DIR-CSV-2,,Dirección CSV Dos Editada,D2,directorate,5,,1\n";

    $file = UploadedFile::fake()->createWithContent('units.csv', $csv);

    Livewire::actingAs($user)->test(OrganizationStructure::class)
        ->set('importFile', $file)
        ->call('importCsv')
        ->assertHasNoErrors()
        ->assertSet('importErrors', []);

    $this->assertDatabaseHas('organizational_units', ['code' => 'DEP-CSV-1', 'name' => 'Departamento CSV']);
    $this->assertDatabaseHas('organizational_units', ['code' => 'DIR-CSV-2', 'name' => 'Dirección CSV Dos Editada']);
    expect($root)->not->toBeNull();
});

it('reporta filas inválidas sin detener la importación válida', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['directorates.viewAny', 'directorates.create', 'directorates.update']);

    $csv = "code,parent_code,name,acronym,type,sort_order,description,is_active\n";
    $csv .= "DEP-CSV-OK,,Departamento OK,,,department,1,,1\n";
    $csv .= "DEP-CSV-BAD,NO-EXISTE,Departamento Malo,,department,1,,1\n";
    $csv .= "DEP-CSV-TYPE,,Departamento Tipo,,invalido,1,,1\n";

    $file = UploadedFile::fake()->createWithContent('units.csv', $csv);

    $component = Livewire::actingAs($user)->test(OrganizationStructure::class)
        ->set('importFile', $file)
        ->call('importCsv')
        ->assertHasNoErrors();

    expect($component->get('importErrors'))->toHaveCount(2);
    $this->assertDatabaseHas('organizational_units', ['code' => 'DEP-CSV-OK']);
    $this->assertDatabaseMissing('organizational_units', ['code' => 'DEP-CSV-BAD']);
});
