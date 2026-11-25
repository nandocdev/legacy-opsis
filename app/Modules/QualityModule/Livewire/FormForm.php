<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\ConnectModule\Models\Channel;
use App\Modules\QualityModule\Actions\Forms\CreateFormAction;
use App\Modules\QualityModule\Actions\Forms\CreateFormVersionAction;
use App\Modules\QualityModule\Actions\Forms\UpdateFormAction;
use App\Modules\QualityModule\Livewire\Forms\FormData;
use App\Modules\QualityModule\Models\Form;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class FormForm extends Component
{
    public FormData $form;

    public ?Form $record = null;

    public function mount(?Form $form = null): void
    {
        if ($form !== null) {
            Gate::authorize('update', $form);

            $this->record = $form;
            $this->form->fill([
                'code' => $form->code,
                'name' => $form->name,
                'description' => $form->description,
                'channel_id' => $form->channel_id,
                'is_active' => $form->is_active,
            ]);

            return;
        }

        Gate::authorize('create', Form::class);
    }

    public function submit(
        CreateFormAction $createForm,
        UpdateFormAction $updateForm,
        CreateFormVersionAction $createVersion,
    ): void {
        $this->validate([
            'form.code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('quality_forms', 'code')->ignore($this->record?->id),
            ],
            'form.name' => ['required', 'string', 'max:255'],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.channel_id' => ['nullable', 'string', 'exists:channels,id'],
            'form.is_active' => ['boolean'],
        ]);

        if ($this->record !== null) {
            Gate::authorize('update', $this->record);

            $updateForm->execute($this->record, $this->form->all());

            session()->flash('message', 'Formulario actualizado.');
            $this->redirectRoute('quality.forms.index', navigate: true);

            return;
        }

        $form = $createForm->execute($this->form->all());
        $version = $createVersion->execute($form->id);

        session()->flash('message', 'Formulario creado. Continúe con el editor de estructura.');

        $this->redirectRoute('quality.forms.builder', [
            'form' => $form->id,
            'version' => $version->id,
        ], navigate: true);
    }

    public function render()
    {
        return view('quality::livewire.forms.form', [
            'channels' => Channel::orderBy('name')->get(),
        ])->layout('layouts.app', ['title' => $this->record ? 'Editar Formulario' : 'Nuevo Formulario']);
    }
}
