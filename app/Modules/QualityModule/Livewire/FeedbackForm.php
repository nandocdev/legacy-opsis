<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\StoreFeedbackAction;
use App\Modules\QualityModule\DTOs\CreateFeedbackDTO;
use App\Modules\QualityModule\Livewire\Forms\FeedbackFormData;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Feedback;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class FeedbackForm extends Component
{
    public FeedbackFormData $form;

    public Evaluation $evaluation;

    public function mount(Evaluation $evaluation): void
    {
        Gate::authorize('create', [Feedback::class, $evaluation]);

        $this->evaluation = $evaluation;
    }

    public function submit(StoreFeedbackAction $action): void
    {
        $this->authorize('create', [Feedback::class, $this->evaluation]);

        $this->form->validate();

        $action->execute(new CreateFeedbackDTO(
            evaluation_id: $this->evaluation->id,
            obsfeed: $this->form->obsfeed,
            created_by: (int) auth()->id(),
        ));

        session()->flash('message', 'Feedback agregado correctamente.');
        $this->redirectRoute('quality.evaluations.show', $this->evaluation->id);
    }

    public function render()
    {
        return view('quality::livewire.feedback-form')
            ->layout('layouts.app', ['title' => 'Agregar Feedback']);
    }
}
