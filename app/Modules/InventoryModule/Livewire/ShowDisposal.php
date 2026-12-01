<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\ApproveAssetDisposalAction;
use App\Modules\InventoryModule\Actions\AssessAssetDisposalAction;
use App\Modules\InventoryModule\Actions\CancelAssetDisposalAction;
use App\Modules\InventoryModule\Actions\ExecuteAssetDisposalAction;
use App\Modules\InventoryModule\Actions\GetAssetDisposalDetailsAction;
use App\Modules\InventoryModule\Actions\RejectAssetDisposalAction;
use App\Modules\InventoryModule\Actions\StartAssetDisposalReviewAction;
use App\Modules\InventoryModule\Actions\SubmitAssetDisposalAction;
use App\Modules\InventoryModule\DTOs\ApproveAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\AssessAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\CancelAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\ExecuteAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\RejectAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\StartAssetDisposalReviewDTO;
use App\Modules\InventoryModule\DTOs\SubmitAssetDisposalDTO;
use App\Modules\InventoryModule\Livewire\Forms\DisposalAssessmentForm;
use App\Modules\InventoryModule\Livewire\Forms\DisposalDecisionForm;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ShowDisposal extends Component
{
    public AssetDisposal $disposal;

    public object $detail;

    public DisposalAssessmentForm $assessmentForm;

    public DisposalDecisionForm $decisionForm;

    public function mount(AssetDisposal $disposal): void
    {
        $this->authorize('view', AssetDisposal::class);

        $detail = (new GetAssetDisposalDetailsAction)->find((int) $disposal->id);
        abort_if($detail === null, 404);

        $this->disposal = $disposal;
        $this->detail = $detail;
    }

    public function submit(): void
    {
        $this->authorize('submit', AssetDisposal::class);

        (new SubmitAssetDisposalAction)->execute(SubmitAssetDisposalDTO::fromArray([
            'disposal_id' => $this->disposal->id,
            'submitted_by' => Auth::id(),
        ]));

        session()->flash('success', 'Disposición presentada para evaluación.');
        $this->refreshDetail();
    }

    public function startReview(): void
    {
        $this->authorize('review', AssetDisposal::class);

        (new StartAssetDisposalReviewAction)->execute(StartAssetDisposalReviewDTO::fromArray([
            'disposal_id' => $this->disposal->id,
            'review_started_by' => Auth::id(),
        ]));

        session()->flash('success', 'Evaluación iniciada.');
        $this->refreshDetail();
    }

    public function assess(): void
    {
        $this->authorize('assess', AssetDisposal::class);
        $this->assessmentForm->validate();

        (new AssessAssetDisposalAction)->execute(AssessAssetDisposalDTO::fromArray([
            'disposal_id' => $this->disposal->id,
            'assessment_notes' => $this->assessmentForm->assessment_notes,
            'assessment_recommendation' => $this->assessmentForm->assessment_recommendation,
            'assessed_by' => Auth::id(),
        ]));

        session()->flash('success', 'Evaluación registrada.');
        $this->refreshDetail();
    }

    public function approve(): void
    {
        $this->authorize('approve', AssetDisposal::class);

        $this->decisionForm->action = 'approve';
        $this->decisionForm->validateOnly('action');
        $this->decisionForm->validateOnly('comments');

        (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
            'disposal_id' => $this->disposal->id,
            'approved_by' => Auth::id(),
            'approval_comments' => $this->decisionForm->comments,
        ]));

        session()->flash('success', 'Disposición aprobada.');
        $this->refreshDetail();
    }

    public function reject(): void
    {
        $this->authorize('reject', AssetDisposal::class);

        $this->decisionForm->action = 'reject';
        $this->decisionForm->validate();

        (new RejectAssetDisposalAction)->execute(RejectAssetDisposalDTO::fromArray([
            'disposal_id' => $this->disposal->id,
            'rejected_by' => Auth::id(),
            'rejection_reason' => $this->decisionForm->reason,
        ]));

        session()->flash('success', 'Disposición rechazada.');
        $this->refreshDetail();
    }

    public function execute(): void
    {
        $this->authorize('execute', AssetDisposal::class);

        (new ExecuteAssetDisposalAction)->execute(ExecuteAssetDisposalDTO::fromArray([
            'disposal_id' => $this->disposal->id,
            'executed_by' => Auth::id(),
        ]));

        session()->flash('success', 'Baja patrimonial ejecutada.');
        $this->refreshDetail();
    }

    public function cancel(): void
    {
        $this->authorize('cancel', AssetDisposal::class);

        $this->decisionForm->action = 'cancel';
        $this->decisionForm->validate();

        (new CancelAssetDisposalAction)->execute(CancelAssetDisposalDTO::fromArray([
            'disposal_id' => $this->disposal->id,
            'cancelled_by' => Auth::id(),
            'cancellation_reason' => $this->decisionForm->reason,
        ]));

        session()->flash('success', 'Disposición cancelada.');
        $this->refreshDetail();
    }

    public function render()
    {
        return view('inventory::livewire.show-disposal', [
            'disposal' => $this->disposal,
            'detail' => $this->detail,
            'status' => $this->disposal->status,
            'isTerminal' => $this->disposal->status->isTerminal(),
        ]);
    }

    private function refreshDetail(): void
    {
        $this->disposal->refresh();
        $detail = (new GetAssetDisposalDetailsAction)->find((int) $this->disposal->id);
        abort_if($detail === null, 404);
        $this->detail = $detail;
        $this->decisionForm->reset();
        $this->assessmentForm->reset();
    }
}
