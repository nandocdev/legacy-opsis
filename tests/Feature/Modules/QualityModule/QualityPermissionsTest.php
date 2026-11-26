<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;

it('crea el rol auditor con permisos exclusivamente de lectura', function () {
    $auditor = Role::findByName('auditor', 'web');

    $permissions = $auditor->permissions->pluck('name');

    expect($permissions)->toContain(
        'quality.evaluations.view',
        'quality.forms.view',
        'quality.redflags.view',
        'quality.criteria.view',
        'quality.calibrations.view',
        'quality.calibrations.compare',
        'quality.analytics.view',
    );

    expect($permissions)->not->toContain(
        'quality.forms.manage',
        'quality.redflags.manage',
        'quality.queues.manage',
        'quality.evaluations.delete',
        'quality.evaluations.reopen',
    );
});

it('el evaluador puede consultar formularios pero no administrarlos', function () {
    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $this->actingAs($evaluator)->get(route('quality.forms.index'))->assertOk();
    $this->actingAs($evaluator)->get(route('quality.forms.create'))->assertForbidden();
    $this->actingAs($evaluator)->get(route('quality.red-flags.index'))->assertOk();
});

it('el agente no recibe acceso global a calidad', function () {
    $operator = User::factory()->create();
    $operator->assignRole(Role::findByName('operator', 'web'));

    expect($operator->hasAnyPermission([
        'quality.evaluations.view',
        'quality.dashboard.view',
        'quality.forms.view',
    ]))->toBeFalse();

    $this->actingAs($operator)->get(route('quality.evaluations.index'))->assertForbidden();
});

it('el coordinador operativo conserva acceso al panel de calidad', function () {
    $coordinator = User::factory()->create();
    $coordinator->assignRole(Role::findByName('coordinator', 'web'));

    expect($coordinator->hasPermissionTo('quality.dashboard.view'))->toBeTrue()
        ->and($coordinator->hasPermissionTo('quality.evaluations.view'))->toBeTrue();
});

it('separa el permiso de comparación del permiso de evaluación', function () {
    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    expect($evaluator->hasPermissionTo('quality.calibrations.compare'))->toBeFalse()
        ->and($auditor->hasPermissionTo('quality.calibrations.compare'))->toBeTrue();
});

it('separa discusión resolución acuerdos cierre y consulta del resultado', function () {
    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    $coordinator = User::factory()->create();
    $coordinator->assignRole(Role::findByName('quality-coordinator', 'web'));

    $operator = User::factory()->create();
    $operator->assignRole(Role::findByName('operator', 'web'));

    expect($evaluator->hasPermissionTo('quality.calibrations.discuss'))->toBeTrue()
        ->and($evaluator->hasPermissionTo('quality.calibrations.result.view'))->toBeTrue()
        ->and($evaluator->hasPermissionTo('quality.calibrations.resolve'))->toBeFalse()
        ->and($evaluator->hasPermissionTo('quality.calibrations.agreements.manage'))->toBeFalse()
        ->and($evaluator->hasPermissionTo('quality.calibrations.recommendations.manage'))->toBeFalse()
        ->and($evaluator->hasPermissionTo('quality.calibrations.close'))->toBeFalse()
        ->and($auditor->hasPermissionTo('quality.calibrations.result.view'))->toBeTrue()
        ->and($auditor->hasPermissionTo('quality.calibrations.close'))->toBeFalse()
        ->and($coordinator->hasPermissionTo('quality.calibrations.resolve'))->toBeTrue()
        ->and($coordinator->hasPermissionTo('quality.calibrations.agreements.manage'))->toBeTrue()
        ->and($coordinator->hasPermissionTo('quality.calibrations.recommendations.manage'))->toBeTrue()
        ->and($coordinator->hasPermissionTo('quality.calibrations.close'))->toBeTrue()
        ->and($operator->hasAnyPermission([
            'quality.calibrations.discuss',
            'quality.calibrations.resolve',
            'quality.calibrations.close',
            'quality.calibrations.result.view',
        ]))->toBeFalse();
});
