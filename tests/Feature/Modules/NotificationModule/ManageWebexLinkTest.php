<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Livewire\ManageWebexLink;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use Livewire\Livewire;

it('muestra la página de vinculación al usuario autenticado', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('notifications.webex-link'))
        ->assertOk()
        ->assertSee('Vinculación con Webex', false);
});

it('redirige a invitados al login', function () {
    $this->get(route('notifications.webex-link'))->assertRedirect(route('login'));
});

it('genera y desvincula desde el componente', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(ManageWebexLink::class)
        ->call('generate')
        ->assertSet('code', fn ($code) => is_string($code) && str_starts_with($code, 'OPSIS-'))
        ->assertSee('OPSIS-')
        ->call('refreshStatus')
        ->call('unlink')
        ->assertSet('code', null);

    expect(NotificationChannelAccount::where('user_id', $user->id)->count())->toBe(0);
});
