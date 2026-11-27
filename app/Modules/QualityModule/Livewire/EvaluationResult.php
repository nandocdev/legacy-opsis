<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Actions\Evaluations\BuildEvaluationResultAction;
use App\Modules\QualityModule\Actions\Evaluations\ReopenEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\RequestEvaluationReviewAction;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\ReportingModule\Actions\GeneratePdfReportAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvaluationResult extends Component
{
    public Evaluation $evaluation;

    public function mount(Evaluation $evaluation): void
    {
        Gate::authorize('view', $evaluation);

        $this->evaluation = $evaluation->load([
            'queue.channel',
            'employee.team',
            'evaluator',
            'callRecord.queue.channel',
            'formVersion.form',
            'formVersion.classifications',
            'formVersion.redFlags.redFlagCriteria',
            'scores.criteriaVersion.criteria',
            'redFlags.redFlagCriteria',
            'feedbacks.creator',
            'calibrations.creator',
            'coachingSessions.owner',
            'coachingSessions.commitments',
            'improvementPlans',
            'sourceCalibrationSessions.facilitator',
            'sourceCalibrationSessions.participants',
            'calibrationParticipant.session',
        ]);
    }

    public function reopen(ReopenEvaluationAction $action): void
    {
        Gate::authorize('reopen', $this->evaluation);

        $action->execute($this->evaluation, (int) auth()->id());

        $this->redirectRoute('quality.evaluations.show', ['evaluation' => $this->evaluation->id], navigate: true);
    }

    public function requestReview(RequestEvaluationReviewAction $action): void
    {
        Gate::authorize('review', $this->evaluation);

        $action->execute($this->evaluation, (int) auth()->id());
        $this->evaluation->refresh();
        session()->flash('message', 'Revisión solicitada.');
    }

    public function exportPdf(GeneratePdfReportAction $action, BuildEvaluationResultAction $builder): StreamedResponse
    {
        Gate::authorize('view', $this->evaluation);
        Gate::authorize('reports.export', User::class);

        return $action->execute(
            data: [
                'evaluation' => $this->evaluation,
                'result' => $builder->execute($this->evaluation),
            ],
            view: 'quality::reports.evaluation',
            title: 'Evaluación de Calidad — '.($this->evaluation->employee?->full_name ?? $this->evaluation->id),
        );
    }

    public function render(BuildEvaluationResultAction $builder)
    {
        return view('quality::livewire.evaluation-result', [
            'result' => $builder->execute($this->evaluation),
        ])->layout('layouts.app', ['title' => 'Resultado de Evaluación']);
    }
}
