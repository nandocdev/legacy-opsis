<?php

declare(strict_types=1);

use App\Modules\CommunicationsModule\Livewire\Home;
use App\Modules\CommunicationsModule\Models\News;
use App\Modules\CoreModule\Models\User;
use Livewire\Livewire;

it('renders home portal for guests without private data', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertSee('Noticias Internas', false);
    $response->assertSee('Shout-outs', false);
    $response->assertSee('Accesos Rápidos', false);
    $response->assertSee('Avisos Importantes', false);
    $response->assertSee('Próximos Eventos', false);
});

it('exposes featured news, notices and quick links', function () {
    $author = User::withoutEvents(fn () => User::factory()->create());
    News::create([
        'title' => 'Comunicado Portal Test',
        'slug' => 'comunicado-portal-test-'.uniqid(),
        'content' => 'Contenido de prueba del portal.',
        'author_id' => $author->id,
        'is_active' => true,
        'published_at' => now()->subHour(),
        'status' => 'published',
    ]);

    Livewire::test(Home::class)
        ->assertViewHas('featuredNews')
        ->assertViewHas('importantNotices')
        ->assertViewHas('quickLinks')
        ->assertViewHas('viewingNewsContent');
});

it('sanitizes markdown content against stored xss', function () {
    $clean = app(Home::class)->safeMarkdown('<script>alert(1)</script><p>Hola <strong>mundo</strong></p><a href="javascript:alert(1)">x</a>');

    expect($clean)->not->toContain('<script>')
        ->and($clean)->not->toContain('javascript:')
        ->and($clean)->toContain('<strong>mundo</strong>');
});
