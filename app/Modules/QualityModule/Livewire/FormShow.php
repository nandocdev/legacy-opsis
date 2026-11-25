<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormVersion;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class FormShow extends Component
{
    public Form $record;

    public FormVersion $version;

    public function mount(Form $form, ?string $version = null): void
    {
        Gate::authorize('view', $form);

        $this->record = $form;

        $this->version = $version !== null
            ? $form->versions()->with($this->relations())->findOrFail($version)
            : ($form->publishedVersion()->with($this->relations())->first()
                ?? $form->latestVersion()->with($this->relations())->firstOrFail());
    }

    public function render()
    {
        return view('quality::livewire.forms.show', [
            'versions' => $this->record->versions()->orderByDesc('version')->get(),
            'sections' => $this->version->sections,
            'classifications' => $this->version->classifications,
            'redFlags' => $this->version->redFlags()->with('redFlagCriteria')->get(),
            'queueConfigurations' => $this->record->queueConfigurations()->with(['queue', 'formVersion'])->get(),
        ])->layout('layouts.app', ['title' => 'Detalle de Formulario']);
    }

    /**
     * @return array<int, string>
     */
    private function relations(): array
    {
        return [
            'sections.criteria.criteriaVersion.criteria',
            'classifications',
        ];
    }
}
