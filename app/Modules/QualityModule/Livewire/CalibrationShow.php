<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Calibrations\AddCalibrationParticipantAction;
use App\Modules\QualityModule\Actions\Calibrations\CancelCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\CheckCalibrationSessionSubmissionReadinessAction;
use App\Modules\QualityModule\Actions\Calibrations\RemoveCalibrationParticipantAction;
use App\Modules\QualityModule\Actions\Calibrations\ScheduleCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\TransitionCalibrationSessionToReviewingAction;
use App\Modules\QualityModule\Actions\Calibrations\UpdateCalibrationParticipantAction;
use App\Modules\QualityModule\Actions\Calibrations\UpdateCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\WithdrawCalibrationParticipantAction;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationType;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Services\CalibrationOptionsService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

class CalibrationShow extends Component
{
    public CalibrationSession $session;

    public string $title = '';

    public string $description = '';

    public string $objective = '';

    public string $type = 'internal';

    public int $scoreThreshold = 10;

    public int $facilitatorId = 0;

    public string $scheduledAt = '';

    public string $cancelReason = '';

    public int $participantUserId = 0;

    public string $participantRole = 'evaluator';

    public string $participantNotes = '';

    /** @var array<string, string> */
    public array $participantRoles = [];

    /** @var array<string, string> */
    public array $participantNotesByParticipant = [];

    public function mount(CalibrationSession $session): void
    {
        Gate::authorize('view', $session);

        $this->session = $this->loadSession($session);
        $this->fillFields();
        $this->syncParticipantFields();
    }

    public function hydrate(): void
    {
        $this->session = $this->loadSession($this->session);
    }

    #[On('calibration-session-updated')]
    public function refreshFromReview(): void
    {
        $this->refreshSession();
    }

    public function saveDetails(UpdateCalibrationSessionAction $action): void
    {
        Gate::authorize('update', $this->session);

        $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'objective' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', 'string'],
            'scoreThreshold' => ['required', 'integer', 'min:0', 'max:100'],
            'facilitatorId' => ['required', 'integer', 'exists:users,id'],
        ]);

        try {
            $action->execute($this->session, [
                'title' => $this->title,
                'description' => $this->description ?: null,
                'objective' => $this->objective ?: null,
                'type' => $this->type,
                'score_threshold' => $this->scoreThreshold,
                'facilitator_id' => $this->facilitatorId,
            ]);
        } catch (\Throwable $exception) {
            $this->addError('details', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Datos de la calibración guardados.');
    }

    public function schedule(ScheduleCalibrationSessionAction $action): void
    {
        Gate::authorize('schedule', $this->session);

        $this->validate(['scheduledAt' => ['required', 'date']]);

        try {
            $action->execute($this->session, $this->scheduledAt);
        } catch (\Throwable $exception) {
            $this->addError('schedule', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Calibración programada.');
    }

    public function start(StartCalibrationSessionAction $action): void
    {
        Gate::authorize('start', $this->session);

        try {
            $action->execute($this->session);
        } catch (\Throwable $exception) {
            $this->addError('start', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Calibración iniciada.');
    }

    public function enableComparison(TransitionCalibrationSessionToReviewingAction $action): void
    {
        Gate::authorize('transitionToReviewing', $this->session);

        try {
            $action->execute($this->session);
        } catch (\Throwable $exception) {
            $this->addError('comparison', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Comparación habilitada.');
        $this->redirectRoute('quality.calibrations.compare', [
            'session' => $this->session->id,
        ], navigate: true);
    }

    public function cancel(CancelCalibrationSessionAction $action): void
    {
        Gate::authorize('cancel', $this->session);

        try {
            $action->execute($this->session, $this->cancelReason ?: null);
        } catch (\Throwable $exception) {
            $this->addError('cancel', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Calibración cancelada.');
    }

    public function addParticipant(AddCalibrationParticipantAction $action): void
    {
        Gate::authorize('addParticipant', $this->session);

        $this->validate([
            'participantUserId' => ['required', 'integer', 'exists:users,id'],
            'participantRole' => ['required', 'string'],
            'participantNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $action->execute(
                $this->session,
                $this->participantUserId,
                CalibrationParticipantRole::from($this->participantRole),
                $this->participantNotes ?: null,
            );
        } catch (\Throwable $exception) {
            $this->addError('participant', $exception->getMessage());

            return;
        }

        $this->reset(['participantUserId', 'participantNotes']);
        $this->refreshSession();
        session()->flash('message', 'Participante agregado.');
    }

    public function updateParticipant(string $participantId, UpdateCalibrationParticipantAction $action): void
    {
        Gate::authorize('updateParticipant', $this->session);

        $participant = $this->findParticipant($participantId);

        try {
            $action->execute(
                $participant,
                CalibrationParticipantRole::from($this->participantRoles[$participantId]),
                $this->participantNotesByParticipant[$participantId] ?? null,
            );
        } catch (\Throwable $exception) {
            $this->addError('participant', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Participante actualizado.');
    }

    public function withdrawParticipant(string $participantId, WithdrawCalibrationParticipantAction $action): void
    {
        $participant = $this->findParticipant($participantId);

        Gate::authorize('withdraw', $participant);

        try {
            $action->execute($participant, $this->participantNotesByParticipant[$participantId] ?? null);
        } catch (\Throwable $exception) {
            $this->addError('participant', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Participante retirado.');
    }

    public function removeParticipant(string $participantId, RemoveCalibrationParticipantAction $action): void
    {
        Gate::authorize('removeParticipant', $this->session);

        try {
            $action->execute($this->findParticipant($participantId));
        } catch (\Throwable $exception) {
            $this->addError('participant', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Participante eliminado.');
    }

    public function render(CalibrationOptionsService $options, CheckCalibrationSessionSubmissionReadinessAction $readiness)
    {
        return view('quality::livewire.calibrations.show', [
            'facilitators' => $options->facilitators(),
            'participantOptions' => $options->participants(),
            'roles' => CalibrationParticipantRole::cases(),
            'types' => CalibrationType::cases(),
            'readiness' => $readiness->execute($this->session),
        ])->layout('layouts.app', ['title' => 'Detalle de Calibración']);
    }

    private function findParticipant(string $participantId): CalibrationParticipant
    {
        return CalibrationParticipant::where('calibration_session_id', $this->session->id)
            ->with('session.employee')
            ->findOrFail($participantId);
    }

    private function fillFields(): void
    {
        $this->title = $this->session->title;
        $this->description = $this->session->description ?? '';
        $this->objective = $this->session->objective ?? '';
        $this->type = $this->session->type->value;
        $this->scoreThreshold = $this->session->score_threshold;
        $this->facilitatorId = $this->session->facilitator_id;
        $this->scheduledAt = $this->session->scheduled_at?->format('Y-m-d\TH:i') ?? '';
    }

    private function syncParticipantFields(): void
    {
        $this->participantRoles = [];
        $this->participantNotesByParticipant = [];

        foreach ($this->session->participants as $participant) {
            $this->participantRoles[$participant->id] = $participant->role->value;
            $this->participantNotesByParticipant[$participant->id] = $participant->notes ?? '';
        }
    }

    private function refreshSession(): void
    {
        $this->session = $this->loadSession($this->session->fresh());
        $this->fillFields();
        $this->syncParticipantFields();
    }

    private function loadSession(CalibrationSession $session): CalibrationSession
    {
        return $session->load([
            'employee.team',
            'queue',
            'formVersion.form',
            'interaction.manualInteraction',
            'sourceEvaluation.evaluator',
            'facilitator',
            'creator',
            'participants.user',
            'participants.evaluation',
        ]);
    }
}
