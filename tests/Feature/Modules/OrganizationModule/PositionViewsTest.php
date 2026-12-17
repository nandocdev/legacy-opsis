<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Livewire\ListPositions;
use App\Modules\OrganizationModule\Livewire\ShowPosition;
use App\Modules\OrganizationModule\Models\Position;
use Livewire\Livewire;

it('renderiza listado y detalle de una posicion sin departamento', function () {
    $user = User::factory()->create(['is_active' => true]);
    $user->givePermissionTo('positions.viewAny');

    $unit = app(CreateOrganizationalUnitAction::class)->execute(
        CreateOrganizationalUnitDTO::fromArray([
            'code' => 'UNI-SD-1',
            'name' => 'Unidad Sin Departamento',
            'type' => 'unit',
        ])
    );

    $position = Position::create([
        'organizational_unit_id' => $unit->id,
        'name' => 'Cargo Sin Departamento',
        'position_code' => 'SD-001',
    ]);

    $this->actingAs($user);

    Livewire::test(ListPositions::class)
        ->assertSee('Cargo Sin Departamento')
        ->assertSee('Unidad Sin Departamento');

    Livewire::test(ShowPosition::class, ['position' => $position])
        ->assertSee('Cargo Sin Departamento')
        ->assertSee('Unidad Sin Departamento')
        ->assertSee('—');
});
