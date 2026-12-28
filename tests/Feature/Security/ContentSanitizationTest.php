<?php

declare(strict_types=1);

use App\Modules\CommunicationsModule\Livewire\Home;
use App\Modules\CommunicationsModule\Models\News;
use App\Modules\CoreModule\Models\User;
use App\Modules\DocumentationModule\Livewire\Admin\ManageWikiArticles;
use App\Modules\DocumentationModule\Models\WikiArticle;
use App\Modules\KnowledgeModule\Livewire\UpsertKnowledgeArticle;
use App\Modules\KnowledgeModule\Models\KnowledgeArticle;
use App\Modules\KnowledgeModule\Models\KnowledgeCategory;
use App\Modules\KnowledgeModule\Models\Queue;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

it('sanitizes stored news html before rendering the news modal', function () {
    $author = User::withoutEvents(fn () => User::factory()->create());

    $news = News::create([
        'title' => 'Noticia con XSS',
        'slug' => 'noticia-xss-'.uniqid(),
        'excerpt' => 'Resumen de la noticia',
        'content' => "## Título seguro\n\n<script>alert('xss')</script>\n\n[malo](javascript:alert(1)) <img src=x onerror=alert(2)>",
        'author_id' => $author->id,
        'is_active' => true,
        'published_at' => now()->subHour(),
        'status' => 'published',
    ]);

    $component = Livewire::test(Home::class)
        ->call('viewNews', $news->id)
        ->assertSet('showNewsModal', true)
        ->assertDontSee('<script>alert', false)
        ->assertDontSee('javascript:alert(1)', false)
        ->assertDontSee('onerror=alert(2)', false)
        ->assertSee('Título seguro', false);

    expect($component->html())->not->toContain('<script>alert')
        ->and(app(Home::class)->safeMarkdown($news->content))
        ->not->toContain('<script')
        ->not->toContain('javascript:')
        ->not->toContain('onerror');
});

it('sanitizes knowledge preview and legacy article content on render', function () {
    $category = KnowledgeCategory::create(['name' => 'Seguridad']);
    $queue = Queue::create(['name' => 'Cola Seguridad', 'priority' => 1, 'is_active' => true]);

    $user = User::factory()->create();
    Permission::firstOrCreate(['name' => 'knowledge.manage', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'knowledge.viewAny', 'guard_name' => 'web']);
    $user->givePermissionTo(['knowledge.manage', 'knowledge.viewAny']);

    Livewire::actingAs($user)
        ->test(UpsertKnowledgeArticle::class)
        ->set('activeTab', 'preview')
        ->set('form.title', 'Vista previa segura')
        ->set('form.content', '<p>Texto</p><script>alert(1)</script><img src=x onerror=alert(2)>')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('onerror=alert(2)', false)
        ->assertSee('<p>Texto</p>', false);

    $article = KnowledgeArticle::create([
        'title' => 'Artículo legado',
        'slug' => 'articulo-legado-'.uniqid(),
        'content' => '<p>Contenido legado</p><script>alert(2)</script>',
        'category_id' => $category->id,
        'status' => 'published',
        'published_at' => now(),
        'created_by' => $user->id,
    ]);
    $article->queues()->sync([$queue->id]);

    $this->actingAs($user)
        ->get(route('knowledge.show', $article->slug))
        ->assertOk()
        ->assertSee('Contenido legado', false)
        ->assertDontSee('<script>alert(2)</script>', false);
});

it('sanitizes documentation content on save and on public render', function () {
    $admin = User::factory()->create();
    Permission::firstOrCreate(['name' => 'articles.manage', 'guard_name' => 'web']);
    $admin->givePermissionTo('articles.manage');

    Livewire::actingAs($admin)
        ->test(ManageWikiArticles::class)
        ->set('title', 'Guía segura')
        ->set('content', '<p>Guía</p><script>alert(\'wiki\')</script><img src=x onerror=alert(2)>')
        ->set('is_published', true)
        ->call('save')
        ->assertHasNoErrors();

    $article = WikiArticle::where('title', 'Guía segura')->firstOrFail();

    expect($article->content)
        ->toContain('<p>Guía</p>')
        ->not->toContain('<script')
        ->not->toContain('onerror');

    // Defensa en profundidad para contenido legado ya almacenado sin sanitizar.
    $article->update(['content' => '<p>Legado</p><script>alert(\'legacy\')</script>']);

    $this->get(route('documentation.show', $article->slug))
        ->assertOk()
        ->assertSee('Legado', false)
        ->assertDontSee('<script>alert(\'legacy\')</script>', false);
});

it('registers throttle middleware on the public call record route', function () {
    $route = Route::getRoutes()->getByName('contact-center.calls.create.public');

    expect($route)->not->toBeNull()
        ->and($route->gatherMiddleware())->toContain('throttle:10,1');
});
