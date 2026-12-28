<?php

declare(strict_types=1);

use App\Http\Middleware\EnsurePasswordChange;
use App\Modules\CoreModule\Models\User;
use App\Shared\Http\Middleware\EnsureTwoFactor;
use Illuminate\Http\Request;

function securityMiddlewareLivewireRequest(string $component, $user): Request
{
    $request = Request::create('/livewire-0f91efea/update', 'POST', [
        'components' => [
            ['snapshot' => json_encode(['memo' => ['name' => $component]])],
        ],
    ]);
    $request->headers->set('X-Livewire', 'true');
    $request->setUserResolver(fn () => $user);

    return $request;
}

it('blocks livewire actions from forced password change users outside security settings', function () {
    $user = User::factory()->create(['force_password_change' => true]);

    $blocked = app(EnsurePasswordChange::class)->handle(
        securityMiddlewareLivewireRequest('communications.home', $user),
        fn () => response('ok'),
    );
    expect($blocked->getStatusCode())->toBe(403);

    $allowed = app(EnsurePasswordChange::class)->handle(
        securityMiddlewareLivewireRequest('pages::settings.security', $user),
        fn () => response('ok'),
    );
    expect($allowed->getStatusCode())->toBe(200)
        ->and($allowed->getContent())->toBe('ok');
});

it('allows forced password change users to access security settings', function () {
    $user = User::factory()->create(['force_password_change' => true]);

    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertOk();
});

it('leaves two factor middleware inactive by default', function () {
    config(['fortify.enforce_two_factor' => false]);

    $user = User::factory()->create();

    $response = app(EnsureTwoFactor::class)->handle(
        securityMiddlewareLivewireRequest('communications.home', $user),
        fn () => response('ok'),
    );

    expect($response->getStatusCode())->toBe(200);
});

it('enforces two factor middleware when enabled and blocks livewire bypasses', function () {
    config(['fortify.enforce_two_factor' => true]);

    $user = User::factory()->create();

    $blocked = app(EnsureTwoFactor::class)->handle(
        securityMiddlewareLivewireRequest('communications.home', $user),
        fn () => response('ok'),
    );
    expect($blocked->getStatusCode())->toBe(403);

    $allowed = app(EnsureTwoFactor::class)->handle(
        securityMiddlewareLivewireRequest('pages::settings.security', $user),
        fn () => response('ok'),
    );
    expect($allowed->getStatusCode())->toBe(200);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('security.edit'));
});

it('allows users with two factor enabled when enforcement is on', function () {
    config(['fortify.enforce_two_factor' => true]);

    $user = User::factory()->withTwoFactor()->create();

    $response = app(EnsureTwoFactor::class)->handle(
        securityMiddlewareLivewireRequest('communications.home', $user),
        fn () => response('ok'),
    );

    expect($response->getStatusCode())->toBe(200);
});
