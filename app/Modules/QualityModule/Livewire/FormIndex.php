<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormVersion;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class FormIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public ?string $statusFilter = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => null],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function publish(string $versionId, PublishFormVersionAction $action): void
    {
        $version = FormVersion::with('form')->findOrFail($versionId);

        Gate::authorize('publish', $version->form);

        $action->execute($version, (int) auth()->id(), reassignQueueConfigurations: true);

        session()->flash('message', "Versión {$version->version} publicada correctamente.");
    }

    public function render()
    {
        $forms = Form::query()
            ->with(['latestVersion', 'publishedVersion', 'queueConfigurations'])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($sub) {
                    $sub->where('name', 'ilike', "%{$this->search}%")
                        ->orWhere('code', 'ilike', "%{$this->search}%");
                });
            })
            ->when($this->statusFilter !== null && $this->statusFilter !== '', function ($query) {
                $query->whereHas('latestVersion', fn ($version) => $version->where('status', $this->statusFilter));
            })
            ->orderBy('name')
            ->paginate(20);

        return view('quality::livewire.forms.index', [
            'forms' => $forms,
        ])->layout('layouts.app', ['title' => 'Formularios de Calidad']);
    }
}
