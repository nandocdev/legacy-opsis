<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Livewire\ManageOrganizationalAssignments;
use App\Modules\PersonnelModule\Models\Employee;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::findByName('admin', 'web'));

    $this->unitA = OrganizationalUnit::query()->create([
        'code' => 'DIR-ORG-A',
        'name' => 'Unidad Origen A',
        'type' => OrganizationalUnitType::Directorate,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->unitB = OrganizationalUnit::query()->create([
        'code' => 'DEP-ORG-B',
        'name' => 'Unidad Destino B',
        'parent_id' => $this->unitA->id,
        'type' => OrganizationalUnitType::Department,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->unassignedEmployee = Employee::factory()->create([
        'is_active' => true,
        'first_name' => 'Carlos',
        'last_name' => 'Libre',
    ]);
});

it('permite asignar un empleado sin unidad, moverlo entre unidades del árbol y desasignarlo', function () {
    $assignmentQuery = app(EmployeeOrganizationalAssignmentQueryInterface::class);

    // 1. Asignar empleado sin unidad hacia unitA desde panel izquierdo
    Livewire::actingAs($this->admin)
        ->test(ManageOrganizationalAssignments::class)
        ->call('selectSourceUnit', null)
        ->set('targetUnitId', $this->unitA->id)
        ->set('selectedLeftIds', [$this->unassignedEmployee->id])
        ->set('validFrom', '2026-03-01')
        ->set('reason', 'Asignación inicial')
        ->call('moveSelectedToTarget')
        ->assertHasNoErrors();

    expect($assignmentQuery->getCurrentAssignment($this->unassignedEmployee->id)?->organizationalUnitId)
        ->toBe($this->unitA->id);

    // 2. Mover de unitA hacia unitB
    Livewire::actingAs($this->admin)
        ->test(ManageOrganizationalAssignments::class)
        ->call('selectSourceUnit', $this->unitA->id)
        ->call('selectTargetUnit', $this->unitB->id)
        ->set('selectedLeftIds', [$this->unassignedEmployee->id])
        ->set('validFrom', '2026-04-01')
        ->set('reason', 'Traslado entre unidades')
        ->call('moveSelectedToTarget')
        ->assertHasNoErrors();

    expect($assignmentQuery->getCurrentAssignment($this->unassignedEmployee->id)?->organizationalUnitId)
        ->toBe($this->unitB->id);

    // 3. Desasignar desde panel derecho
    Livewire::actingAs($this->admin)
        ->test(ManageOrganizationalAssignments::class)
        ->call('selectTargetUnit', $this->unitB->id)
        ->set('selectedRightIds', [$this->unassignedEmployee->id])
        ->set('validFrom', '2026-05-01')
        ->call('unassignSelected')
        ->assertHasNoErrors();

    expect($assignmentQuery->getCurrentAssignment($this->unassignedEmployee->id))->toBeNull();
});

it('permite elegir el origen desde el desplegable y limpia la selección previa', function () {
    $component = Livewire::actingAs($this->admin)
        ->test(ManageOrganizationalAssignments::class)
        ->set('selectedLeftIds', [$this->unassignedEmployee->id])
        ->set('sourceUnitId', $this->unitA->id)
        ->assertSet('selectedLeftIds', []);

    expect($component->viewData('sourceEmployees'))->toBeEmpty();

    $component->set('sourceUnitId', null);

    expect(collect($component->viewData('sourceEmployees'))->pluck('id')->all())
        ->toContain($this->unassignedEmployee->id);
});

it('selecciona y deselecciona todos los colaboradores visibles en origen', function () {
    $second = Employee::factory()->create(['is_active' => true, 'first_name' => 'Ana', 'last_name' => 'Libre']);

    $component = Livewire::actingAs($this->admin)
        ->test(ManageOrganizationalAssignments::class)
        ->call('toggleSelectAllLeft');

    expect(array_map('intval', $component->get('selectedLeftIds')))
        ->toContain($this->unassignedEmployee->id, $second->id);

    $component->call('toggleSelectAllLeft');

    expect($component->get('selectedLeftIds'))->toBeEmpty();

    // Respeta el filtro de búsqueda: solo selecciona los visibles.
    $component->set('search', 'Carlos')->call('toggleSelectAllLeft');

    expect(array_map('intval', $component->get('selectedLeftIds')))
        ->toEqual([$this->unassignedEmployee->id]);
});

it('selecciona y deselecciona todos los colaboradores visibles en destino', function () {
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(
        new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $this->unassignedEmployee->id,
            organizationalUnitId: $this->unitB->id,
            validFrom: '2026-01-01',
        )
    );

    $component = Livewire::actingAs($this->admin)
        ->test(ManageOrganizationalAssignments::class)
        ->set('targetUnitId', $this->unitB->id)
        ->call('toggleSelectAllRight');

    expect(array_map('intval', $component->get('selectedRightIds')))
        ->toEqual([$this->unassignedEmployee->id]);

    $component->call('toggleSelectAllRight');

    expect($component->get('selectedRightIds'))->toBeEmpty();
});

it('muestra todos los colaboradores al elegir Todos en el origen', function () {
    $second = Employee::factory()->create(['is_active' => true, 'first_name' => 'Ana', 'last_name' => 'Libre']);

    $component = Livewire::actingAs($this->admin)
        ->test(ManageOrganizationalAssignments::class)
        ->set('sourceUnitId', 0);

    $ids = collect($component->viewData('sourceEmployees'))->pluck('id')->all();

    expect($ids)->toContain($this->unassignedEmployee->id, $second->id);
});

it('muestra el nombre de la unidad en la lista de origen', function () {
    $component = Livewire::actingAs($this->admin)
        ->test(ManageOrganizationalAssignments::class)
        ->set('sourceUnitId', 0);

    $component->assertSee('Unidad Origen A')->assertDontSee('Equipo #');
});
