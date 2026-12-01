<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Actions\AssignAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Actions\GetAssetAssignmentHistoryAction;
use App\Modules\InventoryModule\Actions\GetCurrentAssetAssignmentAction;
use App\Modules\InventoryModule\Actions\ReturnAssetAction;
use App\Modules\InventoryModule\DTOs\AssignAssetDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\DTOs\ReturnAssetDTO;
use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetAssigned;
use App\Modules\InventoryModule\Events\AssetReturned;
use App\Modules\InventoryModule\Livewire\CreateAssignment;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function createAssignmentFixtures(): array
{
    $catalog = new CreateAssetCatalogAction;

    $category = $catalog->createCategory([
        'code' => 'CUS-'.fake()->unique()->numerify('###'),
        'name' => 'Custodia Test',
    ]);

    $location = $catalog->createLocation([
        'code' => 'CU-'.fake()->unique()->numerify('###'),
        'name' => 'Ubicación Custodia',
        'location_type' => 'office',
    ]);

    $unit = OrganizationalUnit::query()->first() ?? OrganizationalUnit::query()->create([
        'code' => 'CU-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Custodia',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $user = User::query()->first() ?? User::factory()->create();
    $employee = Employee::factory()->create();

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Bien para custodia',
        'created_by' => $user->id,
    ]));

    return compact('category', 'location', 'unit', 'user', 'employee', 'asset');
}

function assignPayload(array $fixtures, array $overrides = []): array
{
    return array_merge([
        'asset_id' => $fixtures['asset']->id,
        'custodian_type' => 'employee',
        'custodian_employee_id' => $fixtures['employee']->id,
        'organizational_unit_id' => $fixtures['unit']->id,
        'location_id' => $fixtures['location']->id,
        'assigned_by' => $fixtures['user']->id,
    ], $overrides);
}

test('asigna un bien disponible a un empleado', function () {
    $f = createAssignmentFixtures();
    Event::fake();

    $assignment = (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f)));

    expect($assignment)->toBeInstanceOf(AssetAssignment::class);
    expect($assignment->custodian_employee_id)->toBe($f['employee']->id);
    expect($assignment->ended_at)->toBeNull();
    expect($f['asset']->refresh()->status)->toBe(AssetStatus::Assigned);
    expect($f['asset']->refresh()->custodian_employee_id)->toBe($f['employee']->id);

    $movement = $f['asset']->movements()->where('movement_type', 'assigned')->first();
    expect($movement)->not->toBeNull();
    expect($movement->reference_type)->toBe('assignment');
    expect((int) $movement->reference_id)->toBe((int) $assignment->id);

    Event::assertDispatched(AssetAssigned::class);
});

test('asigna un bien disponible a una unidad organizativa', function () {
    $f = createAssignmentFixtures();

    $assignment = (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f, [
        'custodian_type' => 'organizational_unit',
        'custodian_employee_id' => null,
        'custodian_unit_id' => $f['unit']->id,
    ])));

    expect($assignment->custodian_unit_id)->toBe($f['unit']->id);
    expect($assignment->custodian_employee_id)->toBeNull();
    expect($f['asset']->refresh()->status)->toBe(AssetStatus::Assigned);
});

test('rechaza asignación en estado incompatible', function () {
    $f = createAssignmentFixtures();
    $f['asset']->forceFill(['status' => AssetStatus::Damaged->value])->save();

    expect(fn () => (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f))))
        ->toThrow(RuntimeException::class, 'no está disponible');
});

test('rechaza segunda asignación vigente', function () {
    $f = createAssignmentFixtures();

    AssetAssignment::query()->create([
        'asset_id' => $f['asset']->id,
        'custodian_employee_id' => $f['employee']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_at' => now(),
        'assigned_by' => $f['user']->id,
    ]);

    expect(fn () => (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f))))
        ->toThrow(RuntimeException::class, 'asignación vigente');
});

test('valida coherencia del custodio y referencias', function () {
    $f = createAssignmentFixtures();

    expect(fn () => (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f, [
        'custodian_employee_id' => null,
    ]))))->toThrow(RuntimeException::class, 'Custodia inválida');

    expect(fn () => (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f, [
        'custodian_employee_id' => 999999,
    ]))))->toThrow(RuntimeException::class, 'no existe');
});

test('exige autorización para asignar desde Livewire', function () {
    Permission::firstOrCreate(['name' => 'inventory.assign', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(CreateAssignment::class)->assertForbidden();

    $user->givePermissionTo('inventory.assign');
    Livewire::test(CreateAssignment::class)->assertOk();
});

test('rechaza custodia ambigua desde Livewire en lugar de error 500', function () {
    Permission::firstOrCreate(['name' => 'inventory.assign', 'guard_name' => 'web']);

    $f = createAssignmentFixtures();
    $user = User::factory()->create();
    $user->givePermissionTo('inventory.assign');
    $this->actingAs($user);

    Livewire::test(CreateAssignment::class)
        ->set('form.asset_id', $f['asset']->id)
        ->set('form.custodian_type', 'employee')
        ->set('form.custodian_employee_id', $f['employee']->id)
        ->set('form.custodian_unit_id', $f['unit']->id)
        ->set('form.organizational_unit_id', $f['unit']->id)
        ->set('form.location_id', $f['location']->id)
        ->call('save')
        ->assertHasErrors(['form.custodian_unit_id' => 'prohibited_if']);

    expect(AssetAssignment::query()->forAsset($f['asset']->id)->count())->toBe(0);
});

test('limpia el custodio contrario al cambiar el tipo', function () {
    Permission::firstOrCreate(['name' => 'inventory.assign', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $user->givePermissionTo('inventory.assign');
    $this->actingAs($user);

    Livewire::test(CreateAssignment::class)
        ->set('form.custodian_type', 'organizational_unit')
        ->set('form.custodian_unit_id', 7)
        ->set('form.custodian_type', 'employee')
        ->assertSet('form.custodian_unit_id', null);
});

test('devuelve un bien y cierra la custodia', function () {
    $f = createAssignmentFixtures();
    Event::fake();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f)));

    $closed = (new ReturnAssetAction)->execute(ReturnAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'condition_at_return' => AssetCondition::Good->value,
        'result_status' => AssetStatus::Available->value,
        'ended_by' => $f['user']->id,
        'end_reason' => 'Fin de uso',
    ]));

    expect($closed->ended_at)->not->toBeNull();
    expect($closed->condition_at_return)->toBe(AssetCondition::Good->value);

    $asset = $f['asset']->refresh();
    expect($asset->status)->toBe(AssetStatus::Available);
    expect($asset->condition)->toBe(AssetCondition::Good);
    expect($asset->custodian_employee_id)->toBeNull();
    expect($asset->movements()->where('movement_type', 'returned')->exists())->toBeTrue();

    Event::assertDispatched(AssetReturned::class);
});

test('rechaza devolución sin asignación vigente', function () {
    $f = createAssignmentFixtures();

    expect(fn () => (new ReturnAssetAction)->execute(ReturnAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'condition_at_return' => AssetCondition::Good->value,
        'result_status' => AssetStatus::Available->value,
        'ended_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no tiene asignación vigente');
});

test('registra condición de retorno y estado definido por el responsable', function () {
    $f = createAssignmentFixtures();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f)));

    (new ReturnAssetAction)->execute(ReturnAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'condition_at_return' => AssetCondition::Poor->value,
        'result_status' => AssetStatus::Damaged->value,
        'ended_by' => $f['user']->id,
    ]));

    $asset = $f['asset']->refresh();
    expect($asset->condition)->toBe(AssetCondition::Poor);
    expect($asset->status)->toBe(AssetStatus::Damaged);
});

test('conserva historial de custodia ordenado', function () {
    $f = createAssignmentFixtures();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f)));
    (new ReturnAssetAction)->execute(ReturnAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'condition_at_return' => AssetCondition::Good->value,
        'result_status' => AssetStatus::Available->value,
        'ended_by' => $f['user']->id,
    ]));
    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f)));

    $history = (new GetAssetAssignmentHistoryAction)->execute(['asset_id' => $f['asset']->id]);
    expect($history->total())->toBe(2);

    $current = (new GetCurrentAssetAssignmentAction)->execute((int) $f['asset']->id);
    expect($current)->not->toBeNull();
    expect($current->ended_at)->toBeNull();
});

test('revierte la operación ante fallo de validación', function () {
    $f = createAssignmentFixtures();

    try {
        (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f, [
            'custodian_employee_id' => 999999,
        ])));
    } catch (RuntimeException) {
    }

    expect(AssetAssignment::query()->forAsset($f['asset']->id)->count())->toBe(0);
    expect($f['asset']->refresh()->status)->toBe(AssetStatus::Available);
    expect($f['asset']->movements()->where('movement_type', 'assigned')->exists())->toBeFalse();
});

test('la base de datos impide doble asignación vigente y borrado de historial', function () {
    $f = createAssignmentFixtures();

    AssetAssignment::query()->create([
        'asset_id' => $f['asset']->id,
        'custodian_employee_id' => $f['employee']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_at' => now(),
        'assigned_by' => $f['user']->id,
    ]);

    try {
        DB::transaction(function () use ($f): void {
            AssetAssignment::query()->create([
                'asset_id' => $f['asset']->id,
                'custodian_employee_id' => $f['employee']->id,
                'organizational_unit_id' => $f['unit']->id,
                'location_id' => $f['location']->id,
                'assigned_at' => now(),
                'assigned_by' => $f['user']->id,
            ]);
        });
        $this->fail('Se esperaba QueryException por doble asignación vigente.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }

    $assignment = AssetAssignment::query()->forAsset($f['asset']->id)->first();
    expect(fn () => $assignment->delete())->toThrow(RuntimeException::class, 'historial de custodia');
});

test('el historial se resuelve en una sola consulta con joins', function () {
    $f = createAssignmentFixtures();
    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray(assignPayload($f)));

    DB::enableQueryLog();
    $history = (new GetAssetAssignmentHistoryAction)->execute(['asset_id' => $f['asset']->id]);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($history->total())->toBe(1);
    expect(count($queries))->toBeLessThanOrEqual(2);
    expect($history->first()->custodian_employee_name)->toContain($f['employee']->first_name);
});
