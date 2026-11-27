<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Improvement\ActivateImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\CancelImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\CompleteImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\FailImprovementPlanAction;
use App\Modules\QualityModule\Actions\Improvement\RecordImprovementPlanFollowUpAction;
use App\Modules\QualityModule\Actions\Improvement\UpdateImprovementActionStatusAction;
use App\Modules\QualityModule\Actions\Improvement\VerifyImprovementAction;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Modules\QualityModule\Enums\ImprovementVerificationResult;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\ImprovementPlan;
use App\Modules\QualityModule\Models\ImprovementPlanAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ImprovementPlanShow extends Component
{
    public ImprovementPlan $plan;

    public string $resultNotes = '';

    public string $followUpProgress = '';

    public string $observations = '';

    public string $evidence = '';

    public string $nextAction = '';

    public string $verificationResult = 'improved';

    public string $verificationEvaluationId = '';

    public string $verificationEvidence = '';

    public string $verificationNotes = '';

    /** @var array<string, string> */
    public array $actionStatus = [];

    /** @var array<string, string> */
    public array $actionNotes = [];

    public function mount(ImprovementPlan $plan): void
    {
        Gate::authorize('view', $plan);

        $this->plan = $this->loadPlan($plan);
        $this->resultNotes = $plan->result_notes ?? '';

        foreach ($this->plan->actions as $action) {
            $this->actionStatus[$action->id] = $action->status->value;
            $this->actionNotes[$action->id] = $action->notes ?? '';
        }
    }

    public function activate(ActivateImprovementPlanAction $action): void
    {
        Gate::authorize('activate', $this->plan);

        $action->execute($this->plan);
        $this->refreshPlan();
        session()->flash('message', 'Plan activado.');
    }

    public function complete(CompleteImprovementPlanAction $action): void
    {
        Gate::authorize('complete', $this->plan);

        $this->validate(['resultNotes' => ['required', 'string', 'max:5000']]);

        $action->execute($this->plan, $this->resultNotes);
        $this->refreshPlan();
        session()->flash('message', 'Plan completado.');
    }

    public function fail(FailImprovementPlanAction $action): void
    {
        Gate::authorize('fail', $this->plan);

        $this->validate(['resultNotes' => ['required', 'string', 'max:5000']]);

        $action->execute($this->plan, $this->resultNotes);
        $this->refreshPlan();
        session()->flash('message', 'Plan marcado como no logrado.');
    }

    public function cancel(CancelImprovementPlanAction $action): void
    {
        Gate::authorize('cancel', $this->plan);

        $action->execute($this->plan, $this->resultNotes ?: null);
        $this->refreshPlan();
        session()->flash('message', 'Plan cancelado.');
    }

    public function recordFollowUp(RecordImprovementPlanFollowUpAction $action): void
    {
        Gate::authorize('recordFollowUp', $this->plan);

        $this->validate(['followUpProgress' => ['required', 'string', 'max:5000']]);

        $action->execute($this->plan, (int) auth()->id(), [
            'progress' => $this->followUpProgress,
            'observations' => $this->observations ?: null,
            'evidence' => $this->evidence ?: null,
            'next_action' => $this->nextAction ?: null,
        ]);

        $this->reset(['followUpProgress', 'observations', 'evidence', 'nextAction']);
        $this->refreshPlan();
        session()->flash('message', 'Seguimiento registrado.');
    }

    public function verify(VerifyImprovementAction $action): void
    {
        Gate::authorize('verify', $this->plan);

        $this->validate([
            'verificationResult' => ['required', 'string'],
            'verificationEvaluationId' => ['nullable', 'string', 'exists:quality_evaluations,id'],
        ]);

        $action->execute(
            $this->plan,
            (int) auth()->id(),
            ImprovementVerificationResult::from($this->verificationResult),
            $this->verificationEvaluationId ?: null,
            $this->verificationEvidence ?: null,
            $this->verificationNotes ?: null,
        );

        $this->reset(['verificationEvaluationId', 'verificationEvidence', 'verificationNotes']);
        $this->refreshPlan();
        session()->flash('message', 'Verificación registrada.');
    }

    public function updateActionStatus(string $actionId, UpdateImprovementActionStatusAction $action): void
    {
        $planAction = ImprovementPlanAction::where('improvement_plan_id', $this->plan->id)->findOrFail($actionId);

        Gate::authorize('update', $this->plan);

        $action->execute(
            $planAction,
            CommitmentStatus::from($this->actionStatus[$actionId]),
            (int) auth()->id(),
            $this->actionNotes[$actionId] ?? null,
        );

        $this->refreshPlan();
        session()->flash('message', 'Acción actualizada.');
    }

    public function render()
    {
        $evaluations = Evaluation::where('employee_id', $this->plan->employee_id)
            ->operational()
            ->where('status', 'completed')
            ->with('queue')
            ->latest('dteval')
            ->get();

        return view('quality::livewire.coaching.plans.show', [
            'verificationResults' => ImprovementVerificationResult::cases(),
            'actionStatuses' => CommitmentStatus::cases(),
            'evaluations' => $evaluations,
        ])->layout('layouts.app', ['title' => 'Detalle del Plan de Mejora']);
    }

    private function refreshPlan(): void
    {
        $this->plan = $this->loadPlan($this->plan->fresh());

        foreach ($this->plan->actions as $action) {
            $this->actionStatus[$action->id] = $action->status->value;
            $this->actionNotes[$action->id] = $action->notes ?? '';
        }
    }

    private function loadPlan(ImprovementPlan $plan): ImprovementPlan
    {
        return $plan->load([
            'employee.team',
            'owner',
            'evaluations.queue',
            'sessions',
            'actions.owner',
            'commitments.owner',
            'followUps.user',
            'verifications.verifier',
            'verifications.evaluation',
        ]);
    }
}
