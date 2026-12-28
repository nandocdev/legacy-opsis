<?php

declare(strict_types=1);

namespace App\Modules\DocumentationModule\Livewire\Admin;

use App\Modules\CommunicationsModule\Models\Category;
use App\Modules\DocumentationModule\Models\WikiArticle;
use App\Shared\Support\HtmlSanitizer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class ManageWikiArticles extends Component
{
    use WithPagination;

    public $search = '';

    public $showModal = false;

    public $editingArticle = null;

    #[Rule('required|string|max:255')]
    public $title = '';

    #[Rule('required|string')]
    public $content = '';

    #[Rule('boolean')]
    public $is_published = false;

    #[Rule('array')]
    public $selectedCategories = [];

    #[Rule('integer')]
    public $sort_order = 0;

    public function render()
    {
        $articles = WikiArticle::with(['author', 'categories'])
            ->when($this->search, function ($query) {
                $query->where('title', 'like', '%'.$this->search.'%');
            })
            ->latest()
            ->paginate(10);

        $categories = Category::active()->ordered()->get();

        return view('documentation::livewire.admin.manage-wiki-articles', [
            'articles' => $articles,
            'categories' => $categories,
        ]);
    }

    public function mount(): void
    {
        Gate::authorize('articles.manage');
    }

    public function createArticle()
    {
        Gate::authorize('articles.manage');
        $this->resetForm();
        $this->showModal = true;
    }

    public function editArticle(WikiArticle $article)
    {
        Gate::authorize('articles.manage');
        $this->editingArticle = $article;
        $this->title = $article->title;
        $this->content = $article->content;
        $this->is_published = $article->is_published;
        $this->selectedCategories = $article->categories->pluck('id')->toArray();
        $this->sort_order = $article->sort_order;
        $this->showModal = true;
    }

    public function save()
    {
        Gate::authorize('articles.manage');
        $this->validate();

        $data = [
            'title' => $this->title,
            'content' => HtmlSanitizer::sanitize($this->content),
            'is_published' => $this->is_published,
            'sort_order' => $this->sort_order,
        ];

        if ($this->editingArticle) {
            $this->editingArticle->update($data);
            $article = $this->editingArticle;
        } else {
            $data['author_id'] = Auth::id();
            $article = WikiArticle::create($data);
        }

        $article->categories()->sync($this->selectedCategories);

        $this->showModal = false;
        $this->resetForm();

        $this->dispatch('toast', [
            'type' => 'success',
            'message' => 'Artículo guardado correctamente.',
        ]);
    }

    public function deleteArticle(WikiArticle $article)
    {
        Gate::authorize('articles.manage');
        $article->delete();

        $this->dispatch('toast', [
            'type' => 'success',
            'message' => 'Artículo eliminado.',
        ]);
    }

    private function resetForm()
    {
        $this->editingArticle = null;
        $this->title = '';
        $this->content = '';
        $this->is_published = false;
        $this->selectedCategories = [];
        $this->sort_order = 0;
    }
}
