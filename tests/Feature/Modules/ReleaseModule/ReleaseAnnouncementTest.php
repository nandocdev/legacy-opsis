<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\ReleaseModule\Actions\CreateReleaseAnnouncementAction;
use App\Modules\ReleaseModule\Actions\PublishReleaseAnnouncementAction;
use App\Modules\ReleaseModule\DTOs\ReleaseAnnouncementDTO;
use App\Modules\ReleaseModule\Enums\ReleaseStatus;
use App\Modules\ReleaseModule\Events\ReleasePublished;
use App\Modules\ReleaseModule\Livewire\Admin\ManageReleases;
use App\Modules\ReleaseModule\Livewire\ReleaseAnnouncementBanner;
use App\Modules\ReleaseModule\Livewire\ReleaseHistory;
use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['services.releases.webhook_secret' => 'test-release-secret']);
});

it('rejects webhook requests when secret is missing or invalid', function (): void {
    $payload = [
        'version' => 'rel-2026.12.30-abc1234',
        'title' => 'Actualización de prueba',
        'commit_sha' => 'abc1234567890',
        'changes' => [
            ['type' => 'feature', 'title' => 'Nueva vista de reportes'],
        ],
    ];

    config(['services.releases.webhook_secret' => '']);
    $this->postJson(route('releases.webhook'), $payload)
        ->assertForbidden();

    config(['services.releases.webhook_secret' => 'test-release-secret']);
    $this->withToken('wrong-secret')
        ->postJson(route('releases.webhook'), $payload)
        ->assertForbidden();
});

it('creates a draft release via webhook and is idempotent by commit_sha', function (): void {
    $payload = [
        'version' => 'rel-2026.12.30-abc1234',
        'title' => 'OPSIS ha evolucionado.',
        'summary' => 'Resumen de la versión.',
        'commit_sha' => 'abc1234567890def',
        'previous_sha' => '0001112223334445',
        'changes' => [
            ['type' => 'feature', 'title' => 'Nuevas herramientas de planificación'],
            ['type' => 'technical', 'title' => 'Refactor interno de acciones'],
        ],
    ];

    $this->withToken('test-release-secret')
        ->postJson(route('releases.webhook'), $payload)
        ->assertCreated()
        ->assertJson([
            'version' => 'rel-2026.12.30-abc1234',
            'status' => 'draft',
            'created' => true,
        ]);

    $this->withToken('test-release-secret')
        ->postJson(route('releases.webhook'), $payload)
        ->assertOk()
        ->assertJson([
            'status' => 'draft',
            'created' => false,
        ]);

    expect(ReleaseAnnouncement::query()->count())->toBe(1);
});

it('hides draft releases and technical changes from users', function (): void {
    $user = User::factory()->create();

    $release = app(CreateReleaseAnnouncementAction::class)->execute(
        ReleaseAnnouncementDTO::fromArray([
            'version' => 'v1.8.0',
            'title' => 'Borrador interno',
            'summary' => 'No visible aún',
            'commit_sha' => 'draft-sha-001',
            'changes' => [
                ['type' => 'feature', 'title' => 'Funcionalidad visible'],
                ['type' => 'technical', 'title' => 'Cambio técnico oculto'],
            ],
        ])
    );

    expect($release->groupedChanges(false))->toHaveKey('feature')
        ->not->toHaveKey('technical');

    $this->actingAs($user);

    Livewire::test(ReleaseAnnouncementBanner::class)
        ->assertDontSee('Borrador interno');

    Livewire::test(ReleaseHistory::class)
        ->assertDontSee('Borrador interno');
});

it('publishes a release, shows banner until dismissed per user, and dispatches event', function (): void {
    Event::fake([ReleasePublished::class]);

    $admin = User::factory()->create();
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $release = app(CreateReleaseAnnouncementAction::class)->execute(
        ReleaseAnnouncementDTO::fromArray([
            'version' => 'v1.8.0',
            'title' => 'OPSIS ha evolucionado.',
            'summary' => 'Nuevas herramientas de planificación.',
            'commit_sha' => 'pub-sha-001',
            'changes' => [
                ['type' => 'feature', 'title' => 'Herramientas de planificación'],
                ['type' => 'improvement', 'title' => 'Consultas más rápidas'],
                ['type' => 'technical', 'title' => 'Ajuste interno CI'],
            ],
        ])
    );

    app(PublishReleaseAnnouncementAction::class)->execute($release, $admin->id);

    Event::assertDispatched(ReleasePublished::class, fn (ReleasePublished $event): bool => $event->release->id === $release->id);

    expect($release->fresh()->status)->toBe(ReleaseStatus::Published);

    // User A sees banner, opens modal, and dismisses it
    $this->actingAs($userA);
    Livewire::test(ReleaseAnnouncementBanner::class)
        ->assertSee('OPSIS ha evolucionado.')
        ->assertSee('v1.8.0')
        ->assertSee('1')
        ->assertSee('novedad')
        ->assertSee('mejora')
        ->assertDontSee('Ajuste interno CI')
        ->call('openModal')
        ->assertSet('showModal', true)
        ->call('dismiss')
        ->assertSet('pendingReleaseId', null)
        ->assertDontSee('OPSIS ha evolucionado.');

    // User A does not see it on a subsequent visit
    Livewire::test(ReleaseAnnouncementBanner::class)
        ->assertDontSee('OPSIS ha evolucionado.');

    // User B still sees the banner
    $this->actingAs($userB);
    Livewire::test(ReleaseAnnouncementBanner::class)
        ->assertSee('OPSIS ha evolucionado.');
});

it('allows only admins to manage, edit, publish, and archive releases', function (): void {
    $adminRole = Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $regularUser = User::factory()->create();

    $release = app(CreateReleaseAnnouncementAction::class)->execute(
        ReleaseAnnouncementDTO::fromArray([
            'version' => 'rel-2026.12.30-xyz',
            'title' => 'Título inicial',
            'summary' => 'Resumen inicial',
            'commit_sha' => 'admin-sha-001',
            'changes' => [
                ['type' => 'fix', 'title' => 'Corrección de filtro'],
            ],
        ])
    );

    $this->actingAs($regularUser)
        ->get(route('admin.releases'))
        ->assertForbidden();

    $this->actingAs($admin);

    Livewire::test(ManageReleases::class)
        ->assertSee('Título inicial')
        ->call('edit', $release->id)
        ->set('form.title', 'Título editado')
        ->call('save')
        ->assertSee('Título editado')
        ->call('publish', $release->id);

    expect($release->fresh()->title)->toBe('Título editado')
        ->and($release->fresh()->status)->toBe(ReleaseStatus::Published);

    Livewire::test(ManageReleases::class)
        ->call('archive', $release->id);

    expect($release->fresh()->status)->toBe(ReleaseStatus::Archived);
});
