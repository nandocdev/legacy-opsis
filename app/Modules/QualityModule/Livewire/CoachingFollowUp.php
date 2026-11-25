<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Coaching\CloseCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\RecordCoachingFollowUpAction;
use App\Modules\QualityModule\Actions\Commitments\RecordCommitmentProgressAction;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Modules\QualityModule\Models\CoachingCommitment;
use App\Modules\QualityModule\Models\CoachingSession;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class CoachingFollowUp extends Component
{
    public CoachingSession $session;

    public string $followUpProgress = '';

    public string $observations = '';

    public string $evidence = '';

    public string $nextAction = '';

    public string $followUpAt = '';

    /** @var array<string, string> */
    public array $commitmentStatus = [];

    /** @var array<string, string> */
    public array $commitmentProgress = [];

    /** @var array<string, string> */
    public array $commitmentEvidence = [];

    public function mount(CoachingSession $session): void
    {
        Gate::authorize('followUp', $session);

        $this->session = $session->load([
            'employee.team',
            'owner',
            'commitments.owner',
            'commitments.progressEntries.user',
            'followUps.user',
        ]);

        foreach ($this->session->commitments as $commitment) {
            $this->commitmentStatus[$commitment->id] = $commitment->status->value;
        }
    }

    public function recordFollowUp(RecordCoachingFollowUpAction $action): void
    {
        Gate::authorize('followUp', $this->session);

        $this->validate([
            'followUpProgress' => ['required', 'string', 'max:5000'],
            'observations' => ['nullable', 'string', 'max:5000'],
            'evidence' => ['nullable', 'string', 'max:5000'],
            'nextAction' => ['nullable', 'string', 'max:5000'],
            'followUpAt' => ['nullable', 'date'],
        ]);

        $action->execute($this->session, (int) auth()->id(), [
            'progress' => $this->followUpProgress,
            'observations' => $this->observations ?: null,
            'evidence' => $this->evidence ?: null,
            'next_action' => $this->nextAction ?: null,
            'follow_up_at' => $this->followUpAt !== '' ? $this->followUpAt : null,
        ]);

        $this->reset(['followUpProgress', 'observations', 'evidence', 'nextAction', 'followUpAt']);
        $this->refreshSession();
        session()->flash('message', 'Seguimiento registrado.');
    }

    public function recordCommitmentProgress(string $commitmentId, RecordCommitmentProgressAction $action): void
    {
        $commitment = CoachingCommitment::where('coaching_session_id', $this->session->id)->findOrFail($commitmentId);

        Gate::authorize('recordProgress', $commitment);

        $this->validate([
            "commitmentProgress.{$commitmentId}" => ['required', 'string', 'max:5000'],
            "commitmentEvidence.{$commitmentId}" => ['nullable', 'string', 'max:5000'],
            "commitmentStatus.{$commitmentId}" => ['nullable', 'string'],
        ]);

        $selectedStatus = $this->commitmentStatus[$commitmentId] ?? null;

        $newStatus = $selectedStatus !== null
            && $selectedStatus !== ''
            && $selectedStatus !== $commitment->status->value
                ? CommitmentStatus::from($selectedStatus)
                : null;

        try {
            $action->execute(
                $commitment,
                (int) auth()->id(),
                $this->commitmentProgress[$commitmentId],
                $this->commitmentEvidence[$commitmentId] ?? null,
                $newStatus,
            );
        } catch (\Throwable $exception) {
            $this->addError('commitment', $exception->getMessage());

            return;
        }

        unset($this->commitmentProgress[$commitmentId], $this->commitmentEvidence[$commitmentId]);
        $this->refreshSession();
        session()->flash('message', 'Avance del compromiso registrado.');
    }

    public function closeSession(CloseCoachingSessionAction $action): void
    {
        Gate::authorize('close', $this->session);

        try {
            $action->execute($this->session);
        } catch (\Throwable $exception) {
            $this->addError('close', $exception->getMessage());

            return;
        }

        session()->flash('message', 'Sesión cerrada.');
        $this->redirectRoute('quality.coaching.show', ['session' => $this->session->id], navigate: true);
    }

    public function render()
    {
        return view('quality::livewire.coaching.follow-up', [
            'statuses' => CommitmentStatus::cases(),
        ])->layout('layouts.app', ['title' => 'Seguimiento de Coaching']);
    }

    private function refreshSession(): void
    {
        $this->session = $this->session->fresh([
            'employee.team',
            'owner',
            'commitments.owner',
            'commitments.progressEntries.user',
            'followUps.user',
        ]);

        foreach ($this->session->commitments as $commitment) {
            $this->commitmentStatus[$commitment->id] = $commitment->status->value;
        }
    }
}
