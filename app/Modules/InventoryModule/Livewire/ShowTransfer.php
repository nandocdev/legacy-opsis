<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\ApproveAssetTransferAction;
use App\Modules\InventoryModule\Actions\CancelAssetTransferAction;
use App\Modules\InventoryModule\Actions\ExecuteAssetTransferAction;
use App\Modules\InventoryModule\Actions\GetAssetTransferDetailsAction;
use App\Modules\InventoryModule\Actions\RejectAssetTransferAction;
use App\Modules\InventoryModule\DTOs\ApproveAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\CancelAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\ExecuteAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\RejectAssetTransferDTO;
use App\Modules\InventoryModule\Enums\AssetTransferStatus;
use App\Modules\InventoryModule\Livewire\Forms\TransferDecisionForm;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetTransfer;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ShowTransfer extends Component
{
    public AssetTransfer $transfer;

    public object $detail;

    public TransferDecisionForm $decision;

    public function mount(AssetTransfer $transfer): void
    {
        $this->authorize('view', Asset::class);

        $detail = (new GetAssetTransferDetailsAction)->find((int) $transfer->id);
        abort_if($detail === null, 404);

        $this->transfer = $transfer;
        $this->detail = $detail;
    }

    public function approve(): void
    {
        $this->authorize('approveTransfer', Asset::class);

        $this->decision->action = 'approve';
        $this->decision->validateOnly('action');
        $this->decision->validateOnly('comments');

        (new ApproveAssetTransferAction)->execute(ApproveAssetTransferDTO::fromArray([
            'transfer_id' => $this->transfer->id,
            'approved_by' => Auth::id(),
            'approval_comments' => $this->decision->comments,
        ]));

        session()->flash('success', 'Transferencia aprobada.');
        $this->refreshDetail();
    }

    public function reject(): void
    {
        $this->authorize('rejectTransfer', Asset::class);

        $this->decision->action = 'reject';
        $this->decision->validate();

        (new RejectAssetTransferAction)->execute(RejectAssetTransferDTO::fromArray([
            'transfer_id' => $this->transfer->id,
            'rejected_by' => Auth::id(),
            'rejection_reason' => $this->decision->reason,
        ]));

        session()->flash('success', 'Transferencia rechazada.');
        $this->refreshDetail();
    }

    public function executeTransfer(): void
    {
        $this->authorize('executeTransfer', Asset::class);

        (new ExecuteAssetTransferAction)->execute(ExecuteAssetTransferDTO::fromArray([
            'transfer_id' => $this->transfer->id,
            'executed_by' => Auth::id(),
        ]));

        session()->flash('success', 'Transferencia ejecutada.');
        $this->refreshDetail();
    }

    public function cancel(): void
    {
        $this->authorize('cancelTransfer', Asset::class);

        $this->decision->action = 'cancel';
        $this->decision->validate();

        (new CancelAssetTransferAction)->execute(CancelAssetTransferDTO::fromArray([
            'transfer_id' => $this->transfer->id,
            'cancelled_by' => Auth::id(),
            'cancellation_reason' => $this->decision->reason,
        ]));

        session()->flash('success', 'Transferencia cancelada.');
        $this->refreshDetail();
    }

    public function render()
    {
        return view('inventory::livewire.show-transfer', [
            'transfer' => $this->transfer,
            'detail' => $this->detail,
            'isPending' => $this->transfer->status === AssetTransferStatus::Pending,
            'isApproved' => $this->transfer->status === AssetTransferStatus::Approved,
        ]);
    }

    private function refreshDetail(): void
    {
        $this->transfer->refresh();
        $detail = (new GetAssetTransferDetailsAction)->find((int) $this->transfer->id);
        abort_if($detail === null, 404);
        $this->detail = $detail;
        $this->decision->reset();
    }
}
