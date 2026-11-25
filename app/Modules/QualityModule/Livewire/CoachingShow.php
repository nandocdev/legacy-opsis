<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Actions\Coaching\CancelCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\CloseCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\CompleteCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\ScheduleCoachingSessionAction;
use App\Modules\QualityModule\Actions\Coaching\UpdateCoachingSessionAction;
use App\Modules\QualityModule\Actions\Commitments\CreateCoachingCommitmentAction;
use App\Modules\QualityModule\Models\CoachingSession;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class CoachingShow extends Component
{
    public CoachingSession $session;

    public string $scheduledAt = '';

    public string $followUpAt = '';

    public string $strengths = '';

    public string $opportunities = '';

    public string $supervisorNotes = '';

    public string $agreements = '';

    public bool $agentAcknowledged = false;

    public string $commitmentDescription = '';

    public int $commitmentOwnerId = 0;

    public string $commitmentDueDate = '';

    public function mount(CoachingSession $session): void
    {
        Gate::authorize('view', $session);

        $this->session = $this->loadSession($session);
        $this->commitmentOwnerId = (int) ($this->session->owner_id ?? auth()->id());
        $this->fillEditableFields();
    }

    public function schedule(ScheduleCoachingSessionAction $action): void
    {
        Gate::authorize('schedule', $this->session);

        $this->validate(['scheduledAt' => ['required', 'date']]);

        $action->execute($this->session, $this->scheduledAt);
        $this->refreshSession();
        session()->flash('message', 'Sesión programada.');
    }

    public function saveDetails(UpdateCoachingSessionAction $action): void
    {
        Gate::authorize('update', $this->session);

        $this->validate([
            'strengths' => ['nullable', 'string', 'max:5000'],
            'opportunities' => ['nullable', 'string', 'max:5000'],
            'supervisorNotes' => ['nullable', 'string', 'max:5000'],
            'agreements' => ['nullable', 'string', 'max:5000'],
            'followUpAt' => ['nullable', 'date'],
        ]);

        $action->execute($this->session, [
            'strengths' => $this->strengths ?: null,
            'opportunities' => $this->opportunities ?: null,
            'supervisor_notes' => $this->supervisorNotes ?: null,
            'agreements' => $this->agreements ?: null,
            'follow_up_at' => $this->followUpAt !== '' ? $this->followUpAt : null,
        ]);

        $this->refreshSession();
        session()->flash('message', 'Detalles guardados.');
    }

    public function complete(CompleteCoachingSessionAction $action): void
    {
        Gate::authorize('complete', $this->session);

        $action->execute($this->session, [
            'strengths' => $this->strengths ?: null,
            'opportunities' => $this->opportunities ?: null,
            'supervisor_notes' => $this->supervisorNotes ?: null,
            'agreements' => $this->agreements ?: null,
            'follow_up_at' => $this->followUpAt !== '' ? $this->followUpAt : null,
            'agent_acknowledged' => $this->agentAcknowledged,
        ]);

        $this->refreshSession();
        session()->flash('message', 'Sesión registrada como realizada.');
    }

    public function cancel(CancelCoachingSessionAction $action): void
    {
        Gate::authorize('cancel', $this->session);

        $action->execute($this->session);
        $this->refreshSession();
        session()->flash('message', 'Sesión cancelada.');
    }

    public function close(CloseCoachingSessionAction $action): void
    {
        Gate::authorize('close', $this->session);

        try {
            $action->execute($this->session);
        } catch (\Throwable $exception) {
            $this->addError('close', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Sesión cerrada.');
    }

    public function addCommitment(CreateCoachingCommitmentAction $action): void
    {
        Gate::authorize('createCommitment', $this->session);

        $this->validate([
            'commitmentDescription' => ['required', 'string', 'max:2000'],
            'commitmentOwnerId' => ['required', 'integer', 'exists:users,id'],
            'commitmentDueDate' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $action->execute(
            $this->session,
            $this->commitmentOwnerId,
            (int) auth()->id(),
            $this->commitmentDescription,
            $this->commitmentDueDate,
        );

        $this->reset(['commitmentDescription', 'commitmentDueDate']);
        $this->refreshSession();
        session()->flash('message', 'Compromiso creado.');
    }

    public function render()
    {
        return view('quality::livewire.coaching.show', [
            'owners' => User::whereHas('roles', fn ($query) => $query->whereIn('name', [
                'supervisor', 'coordinator', 'quality-supervisor', 'quality-coordinator', 'quality-admin', 'admin',
            ]))->orderBy('name')->get(),
        ])->layout('layouts.app', ['title' => 'Detalle de Coaching']);
    }

    private function fillEditableFields(): void
    {
        $this->scheduledAt = $this->session->scheduled_at?->format('Y-m-d\TH:i') ?? '';
        $this->followUpAt = $this->session->follow_up_at?->format('Y-m-d\TH:i') ?? '';
        $this->strengths = $this->session->strengths ?? '';
        $this->opportunities = $this->session->opportunities ?? '';
        $this->supervisorNotes = $this->session->supervisor_notes ?? '';
        $this->agreements = $this->session->agreements ?? '';
        $this->agentAcknowledged = (bool) $this->session->agent_acknowledged;
    }

    private function refreshSession(): void
    {
        $this->session = $this->loadSession($this->session->fresh());
        $this->fillEditableFields();
    }

    private function loadSession(CoachingSession $session): CoachingSession
    {
        return $session->load([
            'evaluation.queue',
            'employee.team',
            'owner',
            'criteria.criteriaVersion.criteria',
            'redFlags',
            'commitments.owner',
            'commitments.progressEntries.user',
            'followUps.user',
            'plans',
        ]);
    }
}
