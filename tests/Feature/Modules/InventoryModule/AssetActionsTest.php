<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Actions\CreateAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Actions\GetAssetDetailsAction;
use App\Modules\InventoryModule\Actions\SearchAssetsAction;
use App\Modules\InventoryModule\Actions\UpdateAssetAction;
use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\DTOs\UpdateAssetDTO;
use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Livewire\ShowAsset;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use Livewire\Livewire;

function createInventoryFixtures(): array
{
    $catalog = new CreateAssetCatalogAction;

    $category = $catalog->createCategory([
        'code' => 'TEC-COM-'.fake()->unique()->numerify('###'),
        'name' => 'Computadoras Test',
    ]);

    $location = $catalog->createLocation([
        'code' => 'OF-'.fake()->unique()->numerify('###'),
        'name' => 'Oficina Test',
        'location_type' => 'office',
    ]);

    $unit = OrganizationalUnit::query()->first() ?? OrganizationalUnit::query()->create([
        'code' => 'U-TEST-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Test',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $user = User::query()->first() ?? User::factory()->create();

    return compact('category', 'location', 'unit', 'user');
}

test('registra un bien con movimiento inicial', function () {
    ['category' => $category, 'location' => $location, 'unit' => $unit, 'user' => $user] = createInventoryFixtures();

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Laptop para operaciones',
        'created_by' => $user->id,
    ]));

    expect($asset)->toBeInstanceOf(Asset::class);
    expect($asset->code)->toStartWith('INV-');
    expect($asset->status)->toBe(AssetStatus::Available);
    expect($asset->movements()->where('movement_type', 'registered')->exists())->toBeTrue();
});

test('rechaza duplicado de código y número patrimonial', function () {
    ['category' => $category, 'location' => $location, 'unit' => $unit, 'user' => $user] = createInventoryFixtures();

    $first = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Bien uno',
        'asset_number' => 'P-'.fake()->unique()->numerify('######'),
        'created_by' => $user->id,
    ]));

    expect(fn () => (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Bien duplicado',
        'code' => $first->code,
        'created_by' => $user->id,
    ])))->toThrow(RuntimeException::class);

    expect(fn () => (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Bien duplicado placa',
        'asset_number' => $first->asset_number,
        'created_by' => $user->id,
    ])))->toThrow(RuntimeException::class);
});

test('edita información descriptiva y conserva historial', function () {
    ['category' => $category, 'location' => $location, 'unit' => $unit, 'user' => $user] = createInventoryFixtures();

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Proyector original',
        'created_by' => $user->id,
    ]));

    $updated = (new UpdateAssetAction)->execute($asset, UpdateAssetDTO::fromArray([
        'description' => 'Proyector actualizado',
        'condition' => AssetCondition::Fair->value,
        'updated_by' => $user->id,
    ]));

    expect($updated->description)->toBe('Proyector actualizado');
    expect($updated->condition)->toBe(AssetCondition::Fair);
});

test('busca y obtiene detalle con relaciones', function () {
    ['category' => $category, 'location' => $location, 'unit' => $unit, 'user' => $user] = createInventoryFixtures();

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Silla ergonómica buscable XYZ',
        'created_by' => $user->id,
    ]));

    $paginator = (new SearchAssetsAction)->execute(['search' => 'ergonómica']);
    expect($paginator->total())->toBeGreaterThanOrEqual(1);

    $detail = (new GetAssetDetailsAction)->execute($asset);
    expect($detail->relationLoaded('category'))->toBeTrue();
    expect($detail->relationLoaded('movements'))->toBeTrue();
});

test('ubica categorías y ubicaciones activas', function () {
    $catalog = new CreateAssetCatalogAction;

    $category = $catalog->createCategory(['code' => 'MOB-'.fake()->unique()->numerify('###'), 'name' => 'Mobiliario']);
    $location = $catalog->createLocation(['code' => 'WH-'.fake()->unique()->numerify('###'), 'name' => 'Almacén', 'location_type' => 'warehouse']);

    expect(AssetCategory::query()->find($category->id))->not->toBeNull();
    expect(AssetLocation::query()->find($location->id))->not->toBeNull();
});

test('la ficha muestra identificación, badges e historiales por sección', function () {
    ['category' => $category, 'location' => $location, 'unit' => $unit, 'user' => $user] = createInventoryFixtures();

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Laptop para ficha rediseñada',
        'created_by' => $user->id,
    ]));

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('inventory.view');
    $this->actingAs($viewer);

    Livewire::test(ShowAsset::class, ['asset' => $asset])
        ->assertOk()
        ->assertSee('Identificación patrimonial')
        ->assertSee('Disponible')
        ->assertSee('Historial de custodia (0)')
        ->assertSee('Historial de movimientos (1)');
});
