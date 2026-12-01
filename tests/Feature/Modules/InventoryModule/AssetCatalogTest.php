<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Actions\CreateAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Actions\UpdateAssetCatalogAction;
use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\Livewire\CreateBrand;
use App\Modules\InventoryModule\Livewire\CreateCategory;
use App\Modules\InventoryModule\Livewire\CreateLocation;
use App\Modules\InventoryModule\Livewire\EditBrand;
use App\Modules\InventoryModule\Livewire\EditCategory;
use App\Modules\InventoryModule\Livewire\EditLocation;
use App\Modules\InventoryModule\Livewire\ListBrands;
use App\Modules\InventoryModule\Livewire\ListCategories;
use App\Modules\InventoryModule\Livewire\ListLocations;
use App\Modules\InventoryModule\Models\AssetBrand;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetLocation;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function createCatalogAsset(array $overrides = []): array
{
    $catalog = new CreateAssetCatalogAction;

    $category = $catalog->createCategory([
        'code' => 'CAT-'.fake()->unique()->numerify('###'),
        'name' => 'Catálogo Test',
    ]);

    $location = $catalog->createLocation([
        'code' => 'LOC-'.fake()->unique()->numerify('###'),
        'name' => 'Sitio Test',
        'location_type' => 'office',
    ]);

    $unit = OrganizationalUnit::query()->first() ?? OrganizationalUnit::query()->create([
        'code' => 'U-CAT-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Catálogo',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $user = User::query()->first() ?? User::factory()->create();

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray(array_merge([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Bien con catálogo',
        'created_by' => $user->id,
    ], $overrides)));

    return compact('category', 'location', 'unit', 'user', 'asset');
}

test('crea catálogos y rechaza códigos duplicados', function () {
    $catalog = new CreateAssetCatalogAction;

    $category = $catalog->createCategory(['code' => 'CAT-DUP', 'name' => 'Original']);
    expect($category->code)->toBe('CAT-DUP');

    expect((new UpdateAssetCatalogAction)->updateCategory($category, [
        'code' => 'CAT-DUP',
        'name' => 'Original',
    ])->code)->toBe('CAT-DUP');

    $other = $catalog->createCategory(['code' => 'CAT-OTHER', 'name' => 'Otra']);
    expect(fn () => (new UpdateAssetCatalogAction)->updateCategory($other, [
        'code' => 'CAT-DUP',
        'name' => 'Otra',
    ]))->toThrow(RuntimeException::class, 'código');

    $brand = $catalog->createBrand(['name' => 'Marca Uno']);
    expect((new UpdateAssetCatalogAction)->updateBrand($brand, [
        'name' => 'Marca Uno',
    ])->name)->toBe('Marca Uno');

    $location = $catalog->createLocation(['code' => 'LOC-DUP', 'name' => 'Sitio', 'location_type' => 'office']);
    expect($location->location_type->value)->toBe('office');
});

test('actualiza catálogos y bloquea ciclos jerárquicos', function () {
    $catalog = new CreateAssetCatalogAction;
    $action = new UpdateAssetCatalogAction;

    $parent = $catalog->createCategory(['code' => 'CAT-P', 'name' => 'Padre']);
    $child = $catalog->createCategory(['code' => 'CAT-C', 'name' => 'Hija', 'parent_id' => $parent->id]);
    expect($child->parent_id)->toBe($parent->id);

    expect(fn () => $action->updateCategory($parent, [
        'code' => 'CAT-P',
        'name' => 'Padre',
        'parent_id' => $child->id,
    ]))->toThrow(RuntimeException::class, 'ciclo');

    expect(fn () => $action->updateCategory($parent, [
        'code' => 'CAT-P',
        'name' => 'Padre',
        'parent_id' => $parent->id,
    ]))->toThrow(RuntimeException::class, 'ciclo');

    $updated = $action->updateLocation(
        $catalog->createLocation(['code' => 'LOC-U', 'name' => 'Vieja', 'location_type' => 'office']),
        ['code' => 'LOC-U', 'name' => 'Nueva', 'location_type' => 'room', 'parent_id' => null]
    );
    expect($updated->name)->toBe('Nueva');
});

test('impide desactivar catálogos con bienes asociados', function () {
    $f = createCatalogAsset();
    $action = new UpdateAssetCatalogAction;

    expect(fn () => $action->setActive($f['category'], false, 'la categoría CAT'))
        ->toThrow(RuntimeException::class, 'bienes asociados');

    expect(fn () => $action->setActive($f['location'], false, 'la ubicación LOC'))
        ->toThrow(RuntimeException::class, 'bienes asociados');

    $free = (new CreateAssetCatalogAction)->createCategory(['code' => 'CAT-FREE', 'name' => 'Libre']);
    $deactivated = $action->setActive($free, false, 'la categoría CAT-FREE');
    expect($deactivated->is_active)->toBeFalse();

    expect($action->setActive($free->refresh(), true, 'la categoría CAT-FREE')->is_active)->toBeTrue();
});

test('exige autorización en listados y formularios de catálogos', function () {
    foreach (['inventory.viewAny', 'inventory.create', 'inventory.update'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ListCategories::class)->assertForbidden();
    Livewire::test(CreateCategory::class)->assertForbidden();
    Livewire::test(ListBrands::class)->assertForbidden();
    Livewire::test(ListLocations::class)->assertForbidden();

    $user->givePermissionTo(['inventory.viewAny', 'inventory.create', 'inventory.update']);

    Livewire::test(ListCategories::class)->assertOk();
    Livewire::test(ListBrands::class)->assertOk();
    Livewire::test(ListLocations::class)->assertOk();

    $f = createCatalogAsset();
    Livewire::test(EditCategory::class, ['category' => $f['category']])->assertOk();
    Livewire::test(EditBrand::class, ['brand' => AssetBrand::query()->first() ?? AssetBrand::create(['name' => 'X', 'is_active' => true])])->assertOk();
    Livewire::test(EditLocation::class, ['location' => $f['location']])->assertOk();
});

test('crea categorías y ubicaciones desde Livewire', function () {
    foreach (['inventory.viewAny', 'inventory.create'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $user = User::factory()->create();
    $user->givePermissionTo(['inventory.viewAny', 'inventory.create']);
    $this->actingAs($user);

    Livewire::test(CreateCategory::class)
        ->set('form.code', 'CAT-LW')
        ->set('form.name', 'Desde Livewire')
        ->call('save')
        ->assertHasNoErrors();

    expect(AssetCategory::query()->where('code', 'CAT-LW')->exists())->toBeTrue();

    Livewire::test(CreateLocation::class)
        ->set('form.code', 'LOC-LW')
        ->set('form.name', 'Desde Livewire')
        ->set('form.location_type', 'warehouse')
        ->call('save')
        ->assertHasNoErrors();

    expect(AssetLocation::query()->where('code', 'LOC-LW')->exists())->toBeTrue();

    Livewire::test(CreateBrand::class)
        ->set('form.name', '')
        ->call('save')
        ->assertHasErrors(['form.name' => 'required']);
});

test('activa y desactiva desde el formulario de edición', function () {
    Permission::firstOrCreate(['name' => 'inventory.update', 'guard_name' => 'web']);

    $f = createCatalogAsset();
    $user = User::factory()->create();
    $user->givePermissionTo('inventory.update');
    $this->actingAs($user);

    $free = (new CreateAssetCatalogAction)->createCategory(['code' => 'CAT-TOG', 'name' => 'Toggle']);

    Livewire::test(EditCategory::class, ['category' => $free])
        ->call('toggle')
        ->assertHasNoErrors();
    expect($free->refresh()->is_active)->toBeFalse();

    expect(fn () => Livewire::test(EditLocation::class, ['location' => $f['location']])->call('toggle'))
        ->toThrow(RuntimeException::class, 'bienes asociados');
});
