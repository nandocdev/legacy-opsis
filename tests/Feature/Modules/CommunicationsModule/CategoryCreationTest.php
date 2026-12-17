<?php

declare(strict_types=1);

use App\Modules\CommunicationsModule\Database\Seeders\CommunicationsPermissionSeeder;
use App\Modules\CoreModule\Models\User;

beforeEach(function () {
    $this->seed(CommunicationsPermissionSeeder::class);

    $this->user = User::factory()->create(['is_active' => true]);
    $this->user->givePermissionTo('communications.manage');
});

it('crea una categoria desde el formulario admin con valores de request en string', function () {
    $this->actingAs($this->user)
        ->post(route('communications.admin.categories.store'), [
            'name' => 'Anuncios de Prueba',
            'color' => '#3B82F6',
            'is_active' => '1',
            'sort_order' => '3',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('categories', [
        'name' => 'Anuncios de Prueba',
        'slug' => 'anuncios-de-prueba',
        'is_active' => true,
        'sort_order' => 3,
    ]);
});

it('crea un tag desde el formulario admin con is_active en string', function () {
    $this->actingAs($this->user)
        ->post(route('communications.admin.tags.store'), [
            'name' => 'etiqueta-prueba',
            'color' => '#6B7280',
            'is_active' => '1',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('tags', [
        'name' => 'etiqueta-prueba',
        'is_active' => true,
    ]);
});
