<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\CancelAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\CloseAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\CompleteAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\DiagnoseAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\GetAssetMaintenanceHistoryAction;
use App\Modules\InventoryModule\Actions\ReceiveAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\ScheduleAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\StartAssetMaintenanceAction;
use App\Modules\InventoryModule\DTOs\CancelAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\CloseAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\CompleteAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\DiagnoseAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\ReceiveAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\ScheduleAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\StartAssetMaintenanceDTO;
use App\Modules\InventoryModule\Livewire\Forms\MaintenanceCancelForm;
use App\Modules\InventoryModule\Livewire\Forms\MaintenanceCloseForm;
use App\Modules\InventoryModule\Livewire\Forms\MaintenanceCompleteForm;
use App\Modules\InventoryModule\Livewire\Forms\MaintenanceDiagnosisForm;
use App\Modules\InventoryModule\Livewire\Forms\MaintenanceReceiveForm;
use App\Modules\InventoryModule\Livewire\Forms\MaintenanceScheduleForm;
use App\Modules\InventoryModule\Livewire\Forms\MaintenanceStartForm;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ShowMaintenance extends Component
{
    public AssetMaintenance $maintenance;

    public object $detail;

    public MaintenanceScheduleForm $scheduleForm;

    public MaintenanceReceiveForm $receiveForm;

    public MaintenanceStartForm $startForm;

    public MaintenanceDiagnosisForm $diagnosisForm;

    public MaintenanceCompleteForm $completeForm;

    public MaintenanceCloseForm $closeForm;

    public MaintenanceCancelForm $cancelForm;

    public function mount(AssetMaintenance $maintenance): void
    {
        $this->authorize('view', Asset::class);

        $detail = (new GetAssetMaintenanceHistoryAction)->find((int) $maintenance->id);
        abort_if($detail === null, 404);

        $this->maintenance = $maintenance;
        $this->detail = $detail;
    }

    public function schedule(): void
    {
        $this->authorize('scheduleMaintenance', Asset::class);
        $this->scheduleForm->validate();

        (new ScheduleAssetMaintenanceAction)->execute(ScheduleAssetMaintenanceDTO::fromArray([
            'maintenance_id' => $this->maintenance->id,
            'scheduled_at' => $this->scheduleForm->scheduled_at,
            'scheduled_by' => Auth::id(),
        ]));

        session()->flash('success', 'Mantenimiento programado.');
        $this->refreshDetail();
    }

    public function receive(): void
    {
        $this->authorize('receiveMaintenance', Asset::class);
        $this->receiveForm->validate();

        (new ReceiveAssetMaintenanceAction)->execute(ReceiveAssetMaintenanceDTO::fromArray([
            'maintenance_id' => $this->maintenance->id,
            'condition_at_receipt' => $this->receiveForm->condition_at_receipt,
            'received_by' => Auth::id(),
            'observations' => $this->receiveForm->observations,
        ]));

        session()->flash('success', 'Activo recibido para mantenimiento.');
        $this->refreshDetail();
    }

    public function start(): void
    {
        $this->authorize('startMaintenance', Asset::class);
        $this->startForm->validate();

        (new StartAssetMaintenanceAction)->execute(StartAssetMaintenanceDTO::fromArray([
            'maintenance_id' => $this->maintenance->id,
            'started_by' => Auth::id(),
            'technician_user_id' => $this->startForm->technician_user_id,
            'provider_name' => $this->startForm->provider_name,
        ]));

        session()->flash('success', 'Intervención iniciada.');
        $this->refreshDetail();
    }

    public function diagnose(): void
    {
        $this->authorize('diagnoseMaintenance', Asset::class);
        $this->diagnosisForm->validate();

        (new DiagnoseAssetMaintenanceAction)->execute(DiagnoseAssetMaintenanceDTO::fromArray([
            'maintenance_id' => $this->maintenance->id,
            'diagnosis' => $this->diagnosisForm->diagnosis,
            'diagnosed_by' => Auth::id(),
            'is_repairable' => $this->diagnosisForm->is_repairable,
            'requires_parts' => $this->diagnosisForm->requires_parts,
            'recommendations' => $this->diagnosisForm->recommendations,
        ]));

        session()->flash('success', 'Diagnóstico registrado.');
        $this->refreshDetail();
    }

    public function complete(): void
    {
        $this->authorize('completeMaintenance', Asset::class);
        $this->completeForm->validate();

        (new CompleteAssetMaintenanceAction)->execute(CompleteAssetMaintenanceDTO::fromArray([
            'maintenance_id' => $this->maintenance->id,
            'work_performed' => $this->completeForm->work_performed,
            'result' => $this->completeForm->result,
            'condition_at_completion' => $this->completeForm->condition_at_completion,
            'completed_by' => Auth::id(),
            'spare_parts_used' => $this->completeForm->spare_parts_used,
            'labor_cost' => $this->completeForm->labor_cost,
            'materials_cost' => $this->completeForm->materials_cost,
            'external_cost' => $this->completeForm->external_cost,
        ]));

        session()->flash('success', 'Intervención completada.');
        $this->refreshDetail();
    }

    public function close(): void
    {
        $this->authorize('closeMaintenance', Asset::class);
        $this->closeForm->validate();

        (new CloseAssetMaintenanceAction)->execute(CloseAssetMaintenanceDTO::fromArray([
            'maintenance_id' => $this->maintenance->id,
            'result_status' => $this->closeForm->result_status,
            'condition_at_close' => $this->closeForm->condition_at_close,
            'closed_by' => Auth::id(),
            'labor_cost' => $this->closeForm->labor_cost,
            'materials_cost' => $this->closeForm->materials_cost,
            'external_cost' => $this->closeForm->external_cost,
            'comments' => $this->closeForm->comments,
        ]));

        session()->flash('success', 'Mantenimiento cerrado.');
        $this->refreshDetail();
    }

    public function cancel(): void
    {
        $this->authorize('cancelMaintenance', Asset::class);
        $this->cancelForm->validate();

        (new CancelAssetMaintenanceAction)->execute(CancelAssetMaintenanceDTO::fromArray([
            'maintenance_id' => $this->maintenance->id,
            'cancelled_by' => Auth::id(),
            'cancellation_reason' => $this->cancelForm->cancellation_reason,
            'resolution_status' => $this->cancelForm->resolution_status,
            'resolution_condition' => $this->cancelForm->resolution_condition,
        ]));

        session()->flash('success', 'Mantenimiento cancelado.');
        $this->refreshDetail();
    }

    public function render()
    {
        return view('inventory::livewire.show-maintenance', [
            'maintenance' => $this->maintenance,
            'detail' => $this->detail,
            'status' => $this->maintenance->status,
            'isOpen' => ! $this->maintenance->status->isTerminal(),
        ]);
    }

    private function refreshDetail(): void
    {
        $this->maintenance->refresh();
        $detail = (new GetAssetMaintenanceHistoryAction)->find((int) $this->maintenance->id);
        abort_if($detail === null, 404);
        $this->detail = $detail;
    }
}
