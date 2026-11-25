<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationParticipantEvaluationAction;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class CalibrationEvaluationEntry extends Component
{
    public function mount(CalibrationSession $session, StartCalibrationParticipantEvaluationAction $action): void
    {
        $participant = CalibrationParticipant::where('calibration_session_id', $session->id)
            ->where('user_id', auth()->id())
            ->with('session')
            ->first();

        abort_if($participant === null, 403, 'No participa en esta calibración.');

        Gate::authorize('startEvaluation', $participant);

        $evaluation = $action->execute($session, $participant, (int) auth()->id());

        $this->redirectRoute('quality.evaluations.show', [
            'evaluation' => $evaluation->id,
        ], navigate: true);
    }

    public function render()
    {
        return view('quality::livewire.calibrations.evaluation-entry')
            ->layout('layouts.app', ['title' => 'Evaluación de Calibración']);
    }
}
