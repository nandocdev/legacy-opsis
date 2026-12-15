<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Calibrations\FinalizeCalibrationParticipantEvaluationAction;
use App\Modules\QualityModule\Actions\Calibrations\SaveCalibrationParticipantEvaluationDraftAction;
use App\Modules\QualityModule\Actions\Evaluations\CalculateEvaluationPreviewAction;
use App\Modules\QualityModule\Actions\Evaluations\FinalizeEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\ReopenEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\RequestEvaluationReviewAction;
use App\Modules\QualityModule\Actions\Evaluations\SaveEvaluationDraftAction;
use App\Modules\QualityModule\Actions\Evaluations\StartAssignedEvaluationAction;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class EvaluationStation extends Component
{
    public Evaluation $evaluation;

    /** @var array<string, array{respuesta: string, comentario: ?string, evidencia: ?string}> */
    public array $answers = [];

    /** @var array<string, bool> */
    public array $selectedRedFlags = [];

    public ?string $callobs = null;

    public bool $isCalibration = false;

    public ?string $calibrationCode = null;

    public ?string $calibrationSessionId = null;

    public bool $canSubmitCalibration = true;

    public function mount(Evaluation $evaluation): void
    {
        $this->evaluation = $evaluation;

        $this->authorizeStationAccess();

        if ($this->evaluation->evaluation_purpose === EvaluationPurpose::Operational
            && $this->evaluation->status === EvaluationStatus::Pending) {
            $this->evaluation = app(StartAssignedEvaluationAction::class)->execute($this->evaluation, (int) auth()->id());
        }

        $this->evaluation = $this->evaluation->load($this->evaluationRelations());

        $this->configureCalibrationContext();

        if ($this->evaluation->status === EvaluationStatus::Completed) {
            $this->redirectRoute('quality.evaluations.result', ['evaluation' => $evaluation->id], navigate: true);

            return;
        }

        $this->callobs = $this->evaluation->callobs;

        foreach ($this->evaluation->formVersion?->sections->flatMap->criteria ?? [] as $criterion) {
            $score = $this->evaluation->scores->firstWhere('criteria_version_id', $criterion->criteria_version_id);

            $this->answers[$criterion->criteria_version_id] = [
                'respuesta' => $score?->respuesta?->value ?? '',
                'comentario' => $score?->comentario,
                'evidencia' => $score?->evidencia,
            ];
        }

        foreach ($this->evaluation->redFlags as $redFlag) {
            $this->selectedRedFlags[$redFlag->red_flag_criteria_id] = true;
        }
    }

    public function hydrate(): void
    {
        $this->authorizeStationAccess();
        $this->evaluation = $this->evaluation->load($this->evaluationRelations());
        $this->configureCalibrationContext();
    }

    public function saveDraft(
        SaveEvaluationDraftAction $action,
        SaveCalibrationParticipantEvaluationDraftAction $calibrationAction,
    ): void {
        Gate::authorize('evaluate', $this->evaluation);

        if ($this->isCalibration) {
            $participant = $this->calibrationParticipant();

            $calibrationAction->execute(
                $participant,
                (int) auth()->id(),
                $this->filledAnswers(),
                $this->redFlagIds(),
                $this->callobs,
            );
        } else {
            $action->execute($this->evaluation, $this->filledAnswers(), $this->redFlagIds(), $this->callobs, false, (int) auth()->id());
        }

        $this->evaluation = $this->evaluation->fresh($this->evaluationRelations());
        session()->flash('message', 'Borrador guardado.');
    }

    public function finalize(
        FinalizeEvaluationAction $action,
        FinalizeCalibrationParticipantEvaluationAction $calibrationAction,
    ): void {
        Gate::authorize('evaluate', $this->evaluation);

        if ($this->isCalibration) {
            $result = $calibrationAction->execute(
                $this->calibrationParticipant(),
                (int) auth()->id(),
                $this->filledAnswers(),
                $this->redFlagIds(),
                $this->callobs,
            );

            session()->flash(
                'message',
                $result->readiness['ready']
                    ? 'Evaluación entregada. La calibración está lista para comparación.'
                    : 'Evaluación entregada. La calibración espera las evaluaciones restantes.',
            );

            $this->redirectRoute('quality.calibrations.show', [
                'session' => $this->calibrationSessionId,
            ], navigate: true);

            return;
        }

        $evaluation = $action->execute($this->evaluation, $this->filledAnswers(), $this->redFlagIds(), $this->callobs, (int) auth()->id());

        $this->redirectRoute('quality.evaluations.result', ['evaluation' => $evaluation->id], navigate: true);
    }

    public function reopen(ReopenEvaluationAction $action): void
    {
        Gate::authorize('reopen', $this->evaluation);

        $action->execute($this->evaluation, (int) auth()->id());
        $this->evaluation = $this->evaluation->fresh($this->evaluationRelations());
    }

    public function requestReview(RequestEvaluationReviewAction $action): void
    {
        Gate::authorize('review', $this->evaluation);

        $action->execute($this->evaluation, (int) auth()->id());
        $this->evaluation = $this->evaluation->fresh($this->evaluationRelations());
        session()->flash('message', 'Revisión solicitada.');
    }

    public function render(CalculateEvaluationPreviewAction $preview)
    {
        $sections = $this->evaluation->formVersion?->sections ?? collect();
        $redFlags = $this->evaluation->formVersion?->redFlags ?? collect();

        $previewResult = $this->evaluation->formVersion !== null
            ? $preview->execute($this->evaluation->formVersion, $this->answers, $this->redFlagIds())
            : null;

        $totalCriteria = $sections->flatMap->criteria->count();
        $answered = collect($this->answers)->filter(fn ($answer) => ($answer['respuesta'] ?? '') !== '')->count();

        return view('quality::livewire.evaluation-station', [
            'sections' => $sections,
            'redFlags' => $redFlags,
            'preview' => $previewResult,
            'totalCriteria' => $totalCriteria,
            'answeredCriteria' => $answered,
            'progress' => $totalCriteria > 0 ? (int) round(($answered / $totalCriteria) * 100) : 0,
        ])->layout('layouts.app', ['title' => $this->isCalibration ? 'Evaluación de Calibración' : 'Estación de Evaluación']);
    }

    /**
     * @return array<string, array{respuesta: string, comentario: ?string, evidencia: ?string}>
     */
    private function filledAnswers(): array
    {
        return collect($this->answers)
            ->filter(fn ($answer) => ($answer['respuesta'] ?? '') !== '')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function redFlagIds(): array
    {
        return collect($this->selectedRedFlags)
            ->filter(fn ($selected) => (bool) $selected)
            ->keys()
            ->all();
    }

    private function authorizeStationAccess(): void
    {
        if ($this->evaluation->status === EvaluationStatus::Completed) {
            Gate::authorize('view', $this->evaluation);

            return;
        }

        Gate::authorize('evaluate', $this->evaluation);
    }

    private function configureCalibrationContext(): void
    {
        if ($this->evaluation->evaluation_purpose !== EvaluationPurpose::Calibration) {
            return;
        }

        $participant = $this->evaluation->calibrationParticipant;

        abort_if($participant === null, 403, 'La evaluación no tiene participación de calibración.');

        $this->isCalibration = true;
        $this->calibrationCode = $participant->session?->code;
        $this->calibrationSessionId = $participant->session?->id;
        $this->canSubmitCalibration = $participant->user_id === auth()->id()
            && $participant->session?->status === CalibrationSessionStatus::InProgress
            && $participant->status === CalibrationParticipantStatus::Assigned
            && $participant->role->canEvaluate();
    }

    private function calibrationParticipant(): CalibrationParticipant
    {
        return CalibrationParticipant::where('evaluation_id', $this->evaluation->id)->firstOrFail();
    }

    /**
     * @return array<int, string>
     */
    private function evaluationRelations(): array
    {
        return [
            'queue.channel',
            'employee.team',
            'evaluator',
            'callRecord.queue.channel',
            'interaction.queue.channel',
            'interaction.agent',
            'interaction.file',
            'interaction.manualInteraction',
            'formVersion.form',
            'formVersion.sections.criteria.criteriaVersion.criteria',
            'formVersion.classifications',
            'formVersion.redFlags.redFlagCriteria',
            'scores',
            'redFlags',
            'calibrationParticipant.session',
        ];
    }
}
