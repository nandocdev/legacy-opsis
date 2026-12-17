<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Models\Criteria;

it('abre editar y crear criterios con permiso update', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));
    $criteria = Criteria::create(['code' => 'REPRO-'.uniqid()]);

    $this->actingAs($admin);
    $this->get(route('quality.criteria.edit', $criteria))->assertOk();
    $this->get(route('quality.criteria.create'))->assertOk();
});

it('niega editar sin update y 404 con ulid inexistente', function () {
    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));
    $criteria = Criteria::create(['code' => 'REPRO2-'.uniqid()]);

    $this->actingAs($evaluator);
    $this->get(route('quality.criteria.edit', $criteria))->assertForbidden();
    $this->get(route('quality.criteria.edit', '01m9xxxxxxxxxxxxxxxxxxxxxxxx'))->assertNotFound();
});
