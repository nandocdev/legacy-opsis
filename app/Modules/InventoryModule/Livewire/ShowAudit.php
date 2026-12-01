<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\ApproveAssetAuditAction;
use App\Modules\InventoryModule\Actions\CancelAssetAuditAction;
use App\Modules\InventoryModule\Actions\CloseAssetAuditAction;
use App\Modules\InventoryModule\Actions\CompleteAssetAuditAction;
use App\Modules\InventoryModule\Actions\GetAssetAuditItemsAction;
use App\Modules\InventoryModule\Actions\GetAssetAuditSummaryAction;
use App\Modules\InventoryModule\Actions\RejectAssetAuditAction;
use App\Modules\InventoryModule\Actions\ResolveAssetAuditItemAction;
use App\Modules\InventoryModule\Actions\SearchAssetAuditsAction;
use App\Modules\InventoryModule\Actions\StartAssetAuditAction;
use App\Modules\InventoryModule\DTOs\ApproveAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\CancelAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\CloseAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\CompleteAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\RejectAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\ResolveAssetAuditItemDTO;
use App\Modules\InventoryModule\DTOs\StartAssetAuditDTO;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Livewire\Forms\ResolveItemForm;
use App\Modules\InventoryModule\Livewire\Forms\ReviewDecisionForm;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ShowAudit extends Component
{
    use WithPagination;

    public AssetAudit $audit;

    public object $detail;

    /** @var array<string, int> */
    public array $summary = [];

    public string $itemFilter = 'all';

    public ResolveItemForm $resolveForm;

    public ReviewDecisionForm $decisionForm;

    public ?int $resolvingItemId = null;

    public function mount(AssetAudit $audit): void
    {
        $this->authorize('view', AssetAudit::class);

        $detail = (new SearchAssetAuditsAction)->find((int) $audit->id);
        abort_if($detail === null, 404);

        $this->audit = $audit;
        $this->detail = $detail;
        $this->summary = (new GetAssetAuditSummaryAction)->execute((int) $audit->id);
    }

    public function start(): void
    {
        $this->authorize('start', AssetAudit::class);

        try {
            (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
                'audit_id' => $this->audit->id,
                'started_by' => Auth::id(),
            ]));
        } catch (AssetDomainException $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        session()->flash('success', 'Auditoría iniciada y snapshot generado.');
        $this->refreshDetail();
    }

    public function complete(): void
    {
        $this->authorize('review', AssetAudit::class);

        (new CompleteAssetAuditAction)->execute(CompleteAssetAuditDTO::fromArray([
            'audit_id' => $this->audit->id,
            'completed_by' => Auth::id(),
        ]));

        session()->flash('success', 'Levantamiento finalizado y enviado a revisión.');
        $this->refreshDetail();
    }

    public function approve(): void
    {
        $this->authorize('approve', AssetAudit::class);

        $this->decisionForm->action = 'approve';
        $this->decisionForm->validateOnly('action');
        $this->decisionForm->validateOnly('comments');

        (new ApproveAssetAuditAction)->execute(ApproveAssetAuditDTO::fromArray([
            'audit_id' => $this->audit->id,
            'approved_by' => Auth::id(),
            'approval_comments' => $this->decisionForm->comments,
        ]));

        session()->flash('success', 'Auditoría aprobada.');
        $this->refreshDetail();
    }

    public function reject(): void
    {
        $this->authorize('reject', AssetAudit::class);

        $this->decisionForm->action = 'reject';
        $this->decisionForm->validate();

        (new RejectAssetAuditAction)->execute(RejectAssetAuditDTO::fromArray([
            'audit_id' => $this->audit->id,
            'rejected_by' => Auth::id(),
            'rejection_reason' => $this->decisionForm->reason,
        ]));

        session()->flash('success', 'Auditoría devuelta a ejecución.');
        $this->refreshDetail();
    }

    public function close(): void
    {
        $this->authorize('close', AssetAudit::class);

        (new CloseAssetAuditAction)->execute(CloseAssetAuditDTO::fromArray([
            'audit_id' => $this->audit->id,
            'closed_by' => Auth::id(),
        ]));

        session()->flash('success', 'Auditoría cerrada.');
        $this->refreshDetail();
    }

    public function cancel(): void
    {
        $this->authorize('cancel', AssetAudit::class);

        $this->decisionForm->action = 'cancel';
        $this->decisionForm->validate();

        (new CancelAssetAuditAction)->execute(CancelAssetAuditDTO::fromArray([
            'audit_id' => $this->audit->id,
            'cancelled_by' => Auth::id(),
            'cancellation_reason' => $this->decisionForm->reason,
        ]));

        session()->flash('success', 'Auditoría cancelada.');
        $this->refreshDetail();
    }

    public function openResolve(int $itemId): void
    {
        $this->resolvingItemId = $itemId;
        $this->resolveForm->reset();
    }

    public function resolve(): void
    {
        $this->authorize('resolve', AssetAudit::class);

        abort_if($this->resolvingItemId === null, 400);
        $this->resolveForm->validate();

        (new ResolveAssetAuditItemAction)->execute(ResolveAssetAuditItemDTO::fromArray([
            'item_id' => $this->resolvingItemId,
            'resolution_status' => $this->resolveForm->resolution_status,
            'corrective_action' => $this->resolveForm->corrective_action,
            'corrective_reference_type' => $this->resolveForm->corrective_reference_type,
            'corrective_reference_id' => $this->resolveForm->corrective_reference_id,
            'resolved_by' => Auth::id(),
            'resolution_notes' => $this->resolveForm->resolution_notes,
        ]));

        session()->flash('success', 'Discrepancia conciliada.');
        $this->resolvingItemId = null;
        $this->refreshDetail();
    }

    public function render()
    {
        $filters = match ($this->itemFilter) {
            'pending' => ['only_pending' => true],
            'discrepancies' => ['only_discrepancies' => true],
            default => [],
        };

        return view('inventory::livewire.show-audit', [
            'audit' => $this->audit,
            'detail' => $this->detail,
            'summary' => $this->summary,
            'items' => (new GetAssetAuditItemsAction)->execute((int) $this->audit->id, $filters),
            'status' => $this->audit->status,
        ]);
    }

    private function refreshDetail(): void
    {
        $this->audit->refresh();
        $detail = (new SearchAssetAuditsAction)->find((int) $this->audit->id);
        abort_if($detail === null, 404);
        $this->detail = $detail;
        $this->summary = (new GetAssetAuditSummaryAction)->execute((int) $this->audit->id);
        $this->decisionForm->reset();
        $this->resetPage();
    }
}
