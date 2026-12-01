<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Actions\AssignAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Actions\CreateAssetTransferAction;
use App\Modules\InventoryModule\DTOs\AssignAssetDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetTransferDTO;
use App\Modules\InventoryModule\Livewire\ListAssets;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\InventoryModule\Models\AssetDisposal;
use App\Modules\InventoryModule\Models\AssetTransfer;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Models\Employee;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function createHubFixtures(): array
{
    $catalog = new CreateAssetCatalogAction;

    $category = $catalog->createCategory([
        'code' => 'HUB-'.fake()->unique()->numerify('###'),
        'name' => 'Hub Test',
    ]);

    $location = $catalog->createLocation([
        'code' => 'HUB-'.fake()->unique()->numerify('###'),
        'name' => 'Sitio Hub',
        'location_type' => 'office',
    ]);

    $otherLocation = $catalog->createLocation([
        'code' => 'HUB-'.fake()->unique()->numerify('###'),
        'name' => 'Sitio Hub 2',
        'location_type' => 'office',
    ]);

    $unit = OrganizationalUnit::query()->first() ?? OrganizationalUnit::query()->create([
        'code' => 'HUB-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Hub',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $otherUnit = OrganizationalUnit::query()->create([
        'code' => 'HUB-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Hub 2',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $user = User::query()->first() ?? User::factory()->create();
    $employee = Employee::factory()->create();

    return compact('category', 'location', 'otherLocation', 'unit', 'otherUnit', 'user', 'employee');
}

function hubUser(array $permissions): User
{
    foreach ($permissions as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $user = User::factory()->create();
    $user->givePermissionTo($permissions);
    test()->actingAs($user);

    return $user;
}

test('crea bienes desde el modal del listado', function () {
    $f = createHubFixtures();
    hubUser(['inventory.viewAny', 'inventory.create']);

    Livewire::test(ListAssets::class)
        ->call('openCreate')
        ->set('assetForm.category_id', $f['category']->id)
        ->set('assetForm.description', 'Bien creado desde el hub')
        ->set('assetForm.organizational_unit_id', $f['unit']->id)
        ->set('assetForm.location_id', $f['location']->id)
        ->set('assetForm.condition', 'good')
        ->call('saveCreate')
        ->assertHasNoErrors();

    expect(Asset::query()->where('description', 'Bien creado desde el hub')->exists())->toBeTrue();
});

test('edita bienes desde el modal del listado', function () {
    $f = createHubFixtures();
    hubUser(['inventory.viewAny', 'inventory.update']);

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $f['category']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'description' => 'Bien a editar',
        'created_by' => $f['user']->id,
    ]));

    Livewire::test(ListAssets::class)
        ->call('openEdit', $asset->id)
        ->set('assetForm.description', 'Bien editado desde el hub')
        ->call('saveEdit')
        ->assertHasNoErrors();

    expect($asset->refresh()->description)->toBe('Bien editado desde el hub');
});

test('asigna bienes desde el modal del listado', function () {
    $f = createHubFixtures();
    hubUser(['inventory.viewAny', 'inventory.assign']);

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $f['category']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'description' => 'Bien para asignar desde el hub',
        'created_by' => $f['user']->id,
    ]));

    Livewire::test(ListAssets::class)
        ->call('openAssign', $asset->id)
        ->set('assignmentForm.custodian_type', 'employee')
        ->set('assignmentForm.custodian_employee_id', $f['employee']->id)
        ->call('saveAssign')
        ->assertHasNoErrors();

    expect($asset->refresh()->status->value)->toBe('assigned');
    expect(AssetAssignment::query()->forAsset($asset->id)->active()->exists())->toBeTrue();
});

test('transfiere bienes desde el modal del listado', function () {
    $f = createHubFixtures();
    hubUser(['inventory.viewAny', 'inventory.transfer']);

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $f['category']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'description' => 'Bien para transferir desde el hub',
        'created_by' => $f['user']->id,
    ]));

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $asset->id,
        'custodian_type' => 'organizational_unit',
        'custodian_unit_id' => $f['unit']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ]));

    Livewire::test(ListAssets::class)
        ->call('openTransfer', $asset->id)
        ->assertSee($f['unit']->name)
        ->set('transferForm.destination_unit_id', $f['unit']->id)
        ->set('transferForm.destination_location_id', $f['location']->id)
        ->set('transferForm.destination_custodian_type', 'employee')
        ->set('transferForm.destination_custodian_employee_id', $f['employee']->id)
        ->set('transferForm.reason', 'Cambio de custodio confirmado desde el listado')
        ->call('saveTransfer')
        ->assertHasNoErrors()
        ->assertSee('Transferencia TRF-')
        ->assertSee('ejecutada');

    $transfer = AssetTransfer::query()->forAsset($asset->id)->first();
    expect($transfer)->not->toBeNull();
    expect($transfer->status->value)->toBe('executed');
    expect($asset->refresh()->custodian_employee_id)->toBe($f['employee']->id);
});

test('rechaza una segunda transferencia si ya existe una abierta, sin error 500', function () {
    $f = createHubFixtures();
    hubUser(['inventory.viewAny', 'inventory.transfer']);

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $f['category']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'description' => 'Bien con transferencia abierta',
        'created_by' => $f['user']->id,
    ]));

    (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray([
        'asset_id' => $asset->id,
        'destination_unit_id' => $f['otherUnit']->id,
        'destination_location_id' => $f['otherLocation']->id,
        'destination_custodian_type' => 'employee',
        'destination_custodian_employee_id' => $f['employee']->id,
        'reason' => 'Primera transferencia, queda pendiente de aprobación',
        'requested_by' => $f['user']->id,
    ]));

    Livewire::test(ListAssets::class)
        ->call('openTransfer', $asset->id)
        ->set('transferForm.destination_unit_id', $f['unit']->id)
        ->set('transferForm.destination_location_id', $f['location']->id)
        ->set('transferForm.destination_custodian_type', 'employee')
        ->set('transferForm.destination_custodian_employee_id', $f['employee']->id)
        ->set('transferForm.reason', 'Segunda transferencia sobre el mismo bien')
        ->call('saveTransfer')
        ->assertOk()
        ->assertSee('ya tiene una transferencia pendiente o aprobada');

    expect(AssetTransfer::query()->forAsset($asset->id)->count())->toBe(1);
});

test('solicita bajas desde el modal del listado', function () {
    $f = createHubFixtures();
    hubUser(['inventory.viewAny', 'inventory.disposal.create']);

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $f['category']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'description' => 'Bien para dar de baja desde el hub',
        'created_by' => $f['user']->id,
    ]));

    Livewire::test(ListAssets::class)
        ->call('openDispose', $asset->id)
        ->set('disposalForm.reason', 'damaged')
        ->set('disposalForm.method', 'recycling')
        ->set('disposalForm.justification', 'Bien dañado sin reparación viable, se solicita baja')
        ->call('saveDispose')
        ->assertHasNoErrors();

    expect(AssetDisposal::query()->forAsset($asset->id)->exists())->toBeTrue();
});

test('limpia filtros con el botón Limpiar', function () {
    $f = createHubFixtures();
    hubUser(['inventory.viewAny']);

    Livewire::test(ListAssets::class)
        ->set('search', 'INV-')
        ->set('status', 'available')
        ->call('clearFilters')
        ->assertSet('search', '')
        ->assertSet('status', null)
        ->assertHasNoErrors();
});

test('impide editar un bien retirado incluso desde el modal', function () {
    $f = createHubFixtures();
    hubUser(['inventory.viewAny', 'inventory.update']);

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $f['category']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'description' => 'Bien retirado para prueba de edición',
        'created_by' => $f['user']->id,
    ]));
    $asset->forceFill(['status' => 'retired'])->save();

    Livewire::test(ListAssets::class)
        ->call('openEdit', $asset->id)
        ->set('assetForm.description', 'Cambio no permitido')
        ->call('saveEdit')
        ->assertOk()
        ->assertSee('reversión auditada');

    expect($asset->refresh()->description)->toBe('Bien retirado para prueba de edición');
});

test('muestra el detalle en el panel lateral al seleccionar un bien', function () {
    $f = createHubFixtures();
    hubUser(['inventory.viewAny', 'inventory.view']);

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $f['category']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'description' => 'Bien para ver en el panel lateral',
        'created_by' => $f['user']->id,
    ]));

    Livewire::test(ListAssets::class)
        ->call('selectAsset', $asset->id)
        ->assertSet('panelAssetId', $asset->id)
        ->assertSee($asset->code)
        ->assertSee('Abrir ficha completa')
        ->call('showPanelTab', 'historial')
        ->assertSet('panelTab', 'historial')
        ->assertSee('Registro inicial')
        ->call('clearSelection')
        ->assertSet('panelAssetId', null)
        ->assertSee('Sin bien seleccionado');
});

test('exige autorización para abrir los modales operativos', function () {
    foreach (['inventory.viewAny', 'inventory.assign'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $f = createHubFixtures();
    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $f['category']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'description' => 'Bien para probar autorizaciones del hub',
        'created_by' => $f['user']->id,
    ]));

    $user = User::factory()->create();
    $user->givePermissionTo(['inventory.viewAny', 'inventory.create']);
    $this->actingAs($user);

    Livewire::test(ListAssets::class)->call('openAssign', $asset->id)->assertForbidden();
    Livewire::test(ListAssets::class)->call('openTransfer', $asset->id)->assertForbidden();
    Livewire::test(ListAssets::class)->call('openDispose', $asset->id)->assertForbidden();
});
