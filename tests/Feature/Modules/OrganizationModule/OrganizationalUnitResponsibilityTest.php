<?php

declare(strict_types=1);

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\AssignOrganizationalUnitResponsibleAction;
use App\Modules\OrganizationModule\Actions\ChangeOrganizationalUnitResponsibleAction;
use App\Modules\OrganizationModule\Actions\EndOrganizationalUnitResponsibilityAction;
use App\Modules\OrganizationModule\DTOs\AssignOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\DTOs\ChangeOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\DTOs\EndOrganizationalUnitResponsibilityDTO;
use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitResponsibilityException;
use App\Modules\OrganizationModule\Livewire\OrganizationalUnitDetail;
use App\Modules\OrganizationModule\Livewire\OrganizationStructure;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;
use App\Modules\PersonnelModule\Models\Employee;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::findByName('admin', 'web'));

    $this->unit = OrganizationalUnit::query()->create([
        'code' => 'DIR-TEST-01',
        'name' => 'Dirección de Operaciones Prueba',
        'type' => OrganizationalUnitType::Directorate,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->secondUnit = OrganizationalUnit::query()->create([
        'code' => 'DEP-TEST-02',
        'name' => 'Departamento de Soporte Prueba',
        'parent_id' => $this->unit->id,
        'type' => OrganizationalUnitType::Department,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->userA = User::factory()->create();
    $this->employeeA = Employee::factory()->create([
        'user_id' => $this->userA->id,
        'is_active' => true,
    ]);

    $this->userB = User::factory()->create();
    $this->employeeB = Employee::factory()->create([
        'user_id' => $this->userB->id,
        'is_active' => true,
    ]);

    $this->inactiveEmployee = Employee::factory()->create([
        'is_active' => false,
    ]);
});

it('permite asignación inicial, consulta vigente e historial', function () {
    $this->actingAs($this->admin);

    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);
    $query = app(OrganizationalUnitResponsibilityQueryInterface::class);

    $record = $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
        assignedBy: $this->admin->id,
        reason: 'Nombramiento inicial',
    ));

    expect($record->employee_id)->toBe($this->employeeA->id)
        ->and($record->valid_until)->toBeNull();

    $current = $query->getCurrentResponsible($this->unit->id, '2026-06-01');
    expect($current)->not->toBeNull()
        ->and($current->employeeId)->toBe($this->employeeA->id)
        ->and($current->isCurrent)->toBeTrue()
        ->and($current->status)->toBe('current')
        ->and($current->reason)->toBe('Nombramiento inicial');

    $history = $query->getResponsibilityHistory($this->unit->id);
    expect($history)->toHaveCount(1)
        ->and($history[0]->employeeId)->toBe($this->employeeA->id);
});

it('cambia de responsable cerrando el período anterior y preservando el historial', function () {
    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);
    $changeAction = app(ChangeOrganizationalUnitResponsibleAction::class);
    $query = app(OrganizationalUnitResponsibilityQueryInterface::class);

    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
        assignedBy: $this->admin->id,
        reason: 'Inicio',
    ));

    $changeAction->execute(new ChangeOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        newEmployeeId: $this->employeeB->id,
        validFrom: '2026-06-01',
        assignedBy: $this->admin->id,
        reason: 'Relevo operativo',
    ));

    // Consulta histórica previa al cambio (para ReportingModule)
    $historical = $query->getCurrentResponsible($this->unit->id, '2026-03-15');
    expect($historical)->not->toBeNull()
        ->and($historical->employeeId)->toBe($this->employeeA->id);

    // Consulta posterior al cambio
    $current = $query->getCurrentResponsible($this->unit->id, '2026-06-15');
    expect($current)->not->toBeNull()
        ->and($current->employeeId)->toBe($this->employeeB->id);

    $history = $query->getResponsibilityHistory($this->unit->id);
    expect($history)->toHaveCount(2);
});

it('finaliza una responsabilidad y la unidad queda sin responsable vigente', function () {
    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);
    $endAction = app(EndOrganizationalUnitResponsibilityAction::class);
    $query = app(OrganizationalUnitResponsibilityQueryInterface::class);

    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
        assignedBy: $this->admin->id,
    ));

    $endAction->execute(new EndOrganizationalUnitResponsibilityDTO(
        unitId: $this->unit->id,
        validUntil: '2026-05-01',
        endedBy: $this->admin->id,
        reason: 'Cierre de gestión',
    ));

    expect($query->getCurrentResponsible($this->unit->id, '2026-05-01'))->toBeNull()
        ->and($query->getCurrentResponsible($this->unit->id, '2026-04-30')?->employeeId)->toBe($this->employeeA->id);

    $missingIds = array_map(fn ($u) => $u->id, $query->getUnitsWithoutResponsible('2026-05-01'));
    expect($missingIds)->toContain($this->unit->id);
});

it('distingue responsable vencido y responsable futuro', function () {
    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);
    $query = app(OrganizationalUnitResponsibilityQueryInterface::class);

    // Período vencido respecto a 2026-06-01
    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
        validUntil: '2026-03-01',
        assignedBy: $this->admin->id,
    ));

    // Período futuro respecto a 2026-06-01
    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeB->id,
        validFrom: '2026-08-01',
        validUntil: null,
        assignedBy: $this->admin->id,
    ));

    expect($query->getCurrentResponsible($this->unit->id, '2026-06-01'))->toBeNull()
        ->and($query->getCurrentResponsible($this->unit->id, '2026-08-01')?->employeeId)->toBe($this->employeeB->id);

    $expiredRow = OrganizationalUnitResponsibility::query()
        ->where('organizational_unit_id', $this->unit->id)
        ->where('employee_id', $this->employeeA->id)
        ->firstOrFail();

    $futureRow = OrganizationalUnitResponsibility::query()
        ->where('organizational_unit_id', $this->unit->id)
        ->where('employee_id', $this->employeeB->id)
        ->firstOrFail();

    expect($expiredRow->statusAt('2026-06-01'))->toBe('expired')
        ->and($futureRow->statusAt('2026-06-01'))->toBe('future');
});

it('rechaza empleado inactivo o inexistente', function () {
    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);

    expect(fn () => $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->inactiveEmployee->id,
        validFrom: '2026-01-01',
    )))->toThrow(OrganizationalUnitResponsibilityException::class);

    expect(fn () => $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: 99999999,
        validFrom: '2026-01-01',
    )))->toThrow(OrganizationalUnitResponsibilityException::class);
});

it('rechaza duplicidad de responsables vigentes y períodos superpuestos incluso a nivel PostgreSQL', function () {
    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);

    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
        validUntil: '2026-06-01',
    ));

    // Período superpuesto vía Action
    expect(fn () => $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeB->id,
        validFrom: '2026-04-01',
        validUntil: '2026-08-01',
    )))->toThrow(OrganizationalUnitResponsibilityException::class);

    // Violación directa de EXCLUDE USING gist en PostgreSQL (usando savepoint para no abortar la transacción de prueba)
    if (DB::getDriverName() === 'pgsql') {
        expect(fn () => DB::transaction(fn () => DB::table('organizational_unit_responsibilities')->insert([
            'organizational_unit_id' => $this->unit->id,
            'employee_id' => $this->employeeB->id,
            'valid_from' => '2026-05-01',
            'valid_until' => '2026-07-01',
            'created_at' => now(),
            'updated_at' => now(),
        ])))->toThrow(QueryException::class);
    }

    // Duplicidad de abiertos
    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->secondUnit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
    ));

    expect(fn () => $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->secondUnit->id,
        employeeId: $this->employeeB->id,
        validFrom: '2026-02-01',
    )))->toThrow(OrganizationalUnitResponsibilityException::class);
});

it('permite que un mismo empleado sea responsable de varias unidades', function () {
    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);
    $query = app(OrganizationalUnitResponsibilityQueryInterface::class);

    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
    ));

    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->secondUnit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
    ));

    $units = $query->getUnitsByResponsibleEmployee($this->employeeA->id, '2026-06-01');
    expect($units)->toHaveCount(2);

    $batch = $query->getCurrentResponsiblesForUnits([$this->unit->id, $this->secondUnit->id], '2026-06-01');
    expect($batch)->toHaveKeys([$this->unit->id, $this->secondUnit->id]);
});

it('registra auditoría al asignar, cambiar y finalizar responsabilidades', function () {
    $this->actingAs($this->admin);

    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);
    $changeAction = app(ChangeOrganizationalUnitResponsibleAction::class);
    $endAction = app(EndOrganizationalUnitResponsibilityAction::class);

    $record = $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
        assignedBy: $this->admin->id,
    ));

    $changeAction->execute(new ChangeOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        newEmployeeId: $this->employeeB->id,
        validFrom: '2026-02-01',
        assignedBy: $this->admin->id,
    ));

    $endAction->execute(new EndOrganizationalUnitResponsibilityDTO(
        unitId: $this->unit->id,
        validUntil: '2026-03-01',
        endedBy: $this->admin->id,
    ));

    $logs = AuditLog::query()
        ->where('entity_type', OrganizationalUnitResponsibility::class)
        ->get();

    expect($logs->where('action', 'created')->count())->toBeGreaterThanOrEqual(2)
        ->and($logs->where('action', 'updated')->count())->toBeGreaterThanOrEqual(2);
});

it('no concede permisos ni scopes globales y revoca solo scopes derivados al finalizar responsabilidad', function () {
    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);
    $endAction = app(EndOrganizationalUnitResponsibilityAction::class);

    // Scope independiente previo del usuario A
    $independentScope = UserOrganizationalScope::query()->create([
        'user_id' => $this->userA->id,
        'organizational_unit_id' => $this->secondUnit->id,
        'include_descendants' => true,
        'valid_from' => '2026-01-01',
        'granted_by' => $this->admin->id,
        'reason' => 'Asignación manual independiente',
    ]);

    // Con política explícita de scope derivado activada
    config()->set('core.auto_grant_responsibility_scope', true);

    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
        assignedBy: $this->admin->id,
    ));

    // No otorga permisos RBAC automáticamente
    expect($this->userA->fresh()->hasPermissionTo('directorates.update'))->toBeFalse();

    // Scope derivado creado es NO jerárquico (include_descendants = false)
    $derivedScope = UserOrganizationalScope::query()
        ->where('user_id', $this->userA->id)
        ->where('organizational_unit_id', $this->unit->id)
        ->where('reason', "auto:unit_responsibility:{$this->unit->id}")
        ->first();

    expect($derivedScope)->not->toBeNull()
        ->and($derivedScope->include_descendants)->toBeFalse()
        ->and($derivedScope->revoked_at)->toBeNull();

    // Al finalizar la responsabilidad, revoca el derivado pero conserva el independiente
    $endAction->execute(new EndOrganizationalUnitResponsibilityDTO(
        unitId: $this->unit->id,
        validUntil: '2026-04-01',
        endedBy: $this->admin->id,
    ));

    expect($derivedScope->fresh()->revoked_at)->not->toBeNull()
        ->and($independentScope->fresh()->revoked_at)->toBeNull();
});

it('aplica autorización en la interfaz de detalle de unidad organizacional', function () {
    $operator = User::factory()->create();
    $operator->assignRole(Role::findByName('operator', 'web'));

    $this->actingAs($operator)
        ->get(route('organization.unit-detail', $this->unit->id))
        ->assertForbidden();

    $this->actingAs($this->admin);

    Livewire::test(OrganizationalUnitDetail::class, ['unit' => $this->unit->id])
        ->call('openAssignModal')
        ->set('selectedEmployeeId', $this->employeeA->id)
        ->set('validFrom', '2026-01-01')
        ->set('responsibilityReason', 'Nombramiento UI')
        ->call('saveResponsibility')
        ->assertHasNoErrors()
        ->assertSee($this->employeeA->full_name);
});

it('respeta vigencia temporal en cambios futuros, fechas anteriores inválidas y doble finalización', function () {
    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);
    $changeAction = app(ChangeOrganizationalUnitResponsibleAction::class);
    $endAction = app(EndOrganizationalUnitResponsibilityAction::class);
    $query = app(OrganizationalUnitResponsibilityQueryInterface::class);

    $today = now()->toDateString();
    $futureDate = now()->addDays(10)->toDateString();
    $beforeFutureDate = now()->addDays(9)->toDateString();
    $pastDate = now()->subDays(5)->toDateString();

    config()->set('core.auto_grant_responsibility_scope', true);

    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeA->id,
        validFrom: $today,
        assignedBy: $this->admin->id,
    ));

    // Cambio con fecha anterior al vigente debe fallar
    expect(fn () => $changeAction->execute(new ChangeOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        newEmployeeId: $this->employeeB->id,
        validFrom: $pastDate,
        assignedBy: $this->admin->id,
    )))->toThrow(OrganizationalUnitResponsibilityException::class);

    // Cambio con fecha futura
    $changeAction->execute(new ChangeOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        newEmployeeId: $this->employeeB->id,
        validFrom: $futureDate,
        assignedBy: $this->admin->id,
    ));

    expect($query->getCurrentResponsible($this->unit->id, $today)?->employeeId)->toBe($this->employeeA->id)
        ->and($query->getCurrentResponsible($this->unit->id, $beforeFutureDate)?->employeeId)->toBe($this->employeeA->id)
        ->and($query->getCurrentResponsible($this->unit->id, $futureDate)?->employeeId)->toBe($this->employeeB->id);

    // Scope derivado de A sigue vigente hasta futureDate; scope derivado de B aún no está activo hoy
    $scopeA = UserOrganizationalScope::query()
        ->where('user_id', $this->userA->id)
        ->where('organizational_unit_id', $this->unit->id)
        ->where('reason', "auto:unit_responsibility:{$this->unit->id}")
        ->firstOrFail();

    $scopeB = UserOrganizationalScope::query()
        ->where('user_id', $this->userB->id)
        ->where('organizational_unit_id', $this->unit->id)
        ->where('reason', "auto:unit_responsibility:{$this->unit->id}")
        ->firstOrFail();

    expect($scopeA->revoked_at)->toBeNull()
        ->and($scopeA->valid_until?->toDateString())->toBe($futureDate)
        ->and(UserOrganizationalScope::query()->whereKey($scopeB->id)->activeAt($today)->exists())->toBeFalse()
        ->and(UserOrganizationalScope::query()->whereKey($scopeB->id)->activeAt($futureDate)->exists())->toBeTrue();

    // Finalizar una responsabilidad y luego intentar finalizar de nuevo debe fallar
    $endAction->execute(new EndOrganizationalUnitResponsibilityDTO(
        unitId: $this->unit->id,
        validUntil: $futureDate,
        endedBy: $this->admin->id,
    ));

    expect(fn () => $endAction->execute(new EndOrganizationalUnitResponsibilityDTO(
        unitId: $this->unit->id,
        validUntil: $futureDate,
        endedBy: $this->admin->id,
    )))->toThrow(OrganizationalUnitResponsibilityException::class);
});

it('no revoca scopes derivados de otras unidades vigentes del mismo empleado ni scopes manuales', function () {
    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);
    $endAction = app(EndOrganizationalUnitResponsibilityAction::class);

    config()->set('core.auto_grant_responsibility_scope', true);

    $manualScope = UserOrganizationalScope::query()->create([
        'user_id' => $this->userA->id,
        'organizational_unit_id' => $this->unit->id,
        'include_descendants' => true,
        'valid_from' => now()->toDateString(),
        'granted_by' => $this->admin->id,
        'reason' => 'Scope manual independiente',
    ]);

    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->unit->id,
        employeeId: $this->employeeA->id,
        validFrom: now()->toDateString(),
        assignedBy: $this->admin->id,
    ));

    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->secondUnit->id,
        employeeId: $this->employeeA->id,
        validFrom: now()->toDateString(),
        assignedBy: $this->admin->id,
    ));

    $endAction->execute(new EndOrganizationalUnitResponsibilityDTO(
        unitId: $this->unit->id,
        validUntil: now()->toDateString(),
        endedBy: $this->admin->id,
    ));

    $secondDerivedScope = UserOrganizationalScope::query()
        ->where('user_id', $this->userA->id)
        ->where('organizational_unit_id', $this->secondUnit->id)
        ->where('reason', "auto:unit_responsibility:{$this->secondUnit->id}")
        ->firstOrFail();

    expect($manualScope->fresh()->revoked_at)->toBeNull()
        ->and($secondDerivedScope->revoked_at)->toBeNull();
});

it('no expone responsable vigente si la unidad está inactiva o eliminada lógicamente pero preserva su historial', function () {
    $assignAction = app(AssignOrganizationalUnitResponsibleAction::class);
    $query = app(OrganizationalUnitResponsibilityQueryInterface::class);

    $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $this->secondUnit->id,
        employeeId: $this->employeeA->id,
        validFrom: '2026-01-01',
        assignedBy: $this->admin->id,
    ));

    expect($query->getCurrentResponsible($this->secondUnit->id, '2026-06-01'))->not->toBeNull();

    // Desactivar unidad
    $this->secondUnit->update(['is_active' => false]);

    expect($query->getCurrentResponsible($this->secondUnit->id, '2026-06-01'))->toBeNull()
        ->and($query->getCurrentResponsiblesForUnits([$this->secondUnit->id], '2026-06-01'))->toBe([])
        ->and($query->getUnitsByResponsibleEmployee($this->employeeA->id, '2026-06-01', true))->toBe([])
        ->and($query->getResponsibilityHistory($this->secondUnit->id))->toHaveCount(1);

    // Reactivar unidad
    $this->secondUnit->update(['is_active' => true]);
    expect($query->getCurrentResponsible($this->secondUnit->id, '2026-06-01')?->employeeId)->toBe($this->employeeA->id);

    // Soft-delete unidad
    $this->secondUnit->delete();
    expect($query->getCurrentResponsible($this->secondUnit->id, '2026-06-01'))->toBeNull();
});

it('permite asignar, cambiar y finalizar responsable desde el modal de OrganizationStructure', function () {
    $this->actingAs($this->admin);
    $query = app(OrganizationalUnitResponsibilityQueryInterface::class);

    // 1. Crear unidad con responsable inicial desde OrganizationStructure
    Livewire::test(OrganizationStructure::class)
        ->call('openCreateModal')
        ->set('form.code', 'UNIT-MODAL-01')
        ->set('form.name', 'Unidad Modal Responsable')
        ->set('form.type', OrganizationalUnitType::Unit->value)
        ->set('form.is_active', true)
        ->set('form.responsible_employee_id', $this->employeeA->id)
        ->call('saveUnit')
        ->assertHasNoErrors();

    $createdUnit = OrganizationalUnit::query()->where('code', 'UNIT-MODAL-01')->firstOrFail();
    expect($query->getCurrentResponsible($createdUnit->id)?->employeeId)->toBe($this->employeeA->id);

    // 2. Editar unidad y cambiar responsable a employeeB
    Livewire::test(OrganizationStructure::class)
        ->call('openEditModal', $createdUnit->id)
        ->assertSet('form.responsible_employee_id', $this->employeeA->id)
        ->set('form.responsible_employee_id', $this->employeeB->id)
        ->call('saveUnit')
        ->assertHasNoErrors();

    expect($query->getCurrentResponsible($createdUnit->id)?->employeeId)->toBe($this->employeeB->id);

    // 3. Editar unidad y limpiar responsable (finalizar responsabilidad)
    Livewire::test(OrganizationStructure::class)
        ->call('openEditModal', $createdUnit->id)
        ->assertSet('form.responsible_employee_id', $this->employeeB->id)
        ->set('form.responsible_employee_id', null)
        ->call('saveUnit')
        ->assertHasNoErrors();

    expect($query->getCurrentResponsible($createdUnit->id))->toBeNull()
        ->and($query->getResponsibilityHistory($createdUnit->id))->toHaveCount(2);
});
