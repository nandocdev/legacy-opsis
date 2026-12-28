<?php

declare(strict_types=1);

use App\Modules\CoreModule\Actions\CreateUserAction;
use App\Modules\CoreModule\Actions\UpdateUserAction;
use App\Modules\CoreModule\DTOs\UserDTO;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Policies\UserPolicy;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('does not grant admin.system to the operational wfm role', function () {
    $wfm = User::factory()->create();
    $wfm->assignRole('wfm');

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    expect($wfm->hasPermissionTo('admin.system'))->toBeFalse()
        ->and($admin->hasPermissionTo('admin.system'))->toBeTrue()
        ->and(Gate::forUser($wfm)->allows('admin.system'))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('admin.system'))->toBeTrue();
});

it('does not bypass policies for an admin role without explicit permissions', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $role = Role::findByName('admin', 'web');
    $role->syncPermissions([]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect(Gate::forUser($admin)->allows('audit.view'))->toBeFalse()
        ->and(app(UserPolicy::class)->viewAny($admin))->toBeFalse();
});

it('evaluates user hierarchy using the highest role level', function () {
    $operator = User::factory()->create();
    $operator->assignRole('operator');
    $operator->givePermissionTo('users.edit');

    $supervisor = User::factory()->create();
    $supervisor->assignRole('supervisor');
    $supervisor->givePermissionTo('users.edit');

    $director = User::factory()->create();
    $director->assignRole('director');

    $multiRole = User::factory()->create();
    $multiRole->assignRole('operator');
    $multiRole->assignRole('admin');

    $policy = app(UserPolicy::class);

    expect($policy->update($supervisor, $operator))->toBeTrue()
        ->and($policy->update($operator, $supervisor))->toBeFalse()
        ->and($policy->update($multiRole, $director))->toBeTrue();
});

it('prevents role escalation when updating or creating users', function () {
    $actor = User::factory()->create();
    $actor->assignRole('supervisor');
    $actor->givePermissionTo(['users.edit', 'users.create']);

    $target = User::factory()->create();
    $target->assignRole('operator');

    expect(fn () => app(UpdateUserAction::class)->execute($actor, $target, new UserDTO(
        name: $target->name,
        email: $target->email,
        roles: ['admin'],
    )))->toThrow(AuthorizationException::class);

    expect(fn () => app(CreateUserAction::class)->execute($actor, new UserDTO(
        name: 'Usuario Escalado',
        email: 'escalado-'.uniqid().'@example.test',
        password: 'Password-2026',
        roles: ['admin'],
    )))->toThrow(AuthorizationException::class);

    $updated = app(UpdateUserAction::class)->execute($actor, $target, new UserDTO(
        name: 'Nombre Permitido',
        email: $target->email,
        roles: ['operator'],
    ));

    expect($updated->name)->toBe('Nombre Permitido');
});
