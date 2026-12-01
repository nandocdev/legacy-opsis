<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\CreateAssetTransferAction;
use App\Modules\InventoryModule\DTOs\CreateAssetTransferDTO;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Livewire\Forms\TransferForm;
use App\Modules\InventoryModule\Models\Asset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class CreateTransfer extends Component
{
    public TransferForm $form;

    public ?Asset $originAsset = null;

    public function mount(?int $assetId = null): void
    {
        $this->authorize('transfer', Asset::class);

        if ($assetId !== null) {
            $this->form->asset_id = $assetId;
            $this->loadOrigin();
        }
    }

    public function updatedFormAssetId(): void
    {
        $this->loadOrigin();
    }

    public function updatedFormDestinationCustodianType(string $value): void
    {
        if ($value === 'employee') {
            $this->form->destination_custodian_unit_id = null;
        } else {
            $this->form->destination_custodian_employee_id = null;
        }
    }

    public function save(): void
    {
        $this->authorize('transfer', Asset::class);

        $this->form->validate();

        try {
            $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray([
                'asset_id' => $this->form->asset_id,
                'destination_unit_id' => $this->form->destination_unit_id,
                'destination_location_id' => $this->form->destination_location_id,
                'destination_custodian_type' => $this->form->destination_custodian_type,
                'destination_custodian_employee_id' => $this->form->destination_custodian_employee_id,
                'destination_custodian_unit_id' => $this->form->destination_custodian_unit_id,
                'reason' => $this->form->reason,
                'observations' => $this->form->observations,
                'document_file_ids' => $this->form->parsedDocumentFileIds(),
                'requested_by' => Auth::id(),
            ]));
        } catch (AssetDomainException $e) {
            $this->addError('form.asset_id', $e->getMessage());

            return;
        }

        session()->flash('success', "Transferencia {$transfer->transfer_number} registrada exitosamente.");

        $this->redirectRoute('inventory.transfers.show', ['transfer' => $transfer->id], navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.create-transfer', [
            'assets' => Asset::query()
                ->whereNotIn('status', ['retired', 'lost', 'in_maintenance'])
                ->orderBy('code')
                ->get(),
            'employees' => DB::table('employees')->where('is_active', true)->whereNull('deleted_at')->orderBy('first_name')->select(['id', 'first_name', 'last_name'])->get(),
            'units' => DB::table('organizational_units')->orderBy('name')->select(['id', 'name'])->get(),
            'locations' => DB::table('asset_locations')->where('is_active', true)->orderBy('name')->select(['id', 'name'])->get(),
        ]);
    }

    private function loadOrigin(): void
    {
        $this->originAsset = $this->form->asset_id !== null
            ? Asset::query()->with(['organizationalUnit', 'location'])->find($this->form->asset_id)
            : null;

        if ($this->originAsset !== null) {
            $this->form->destination_unit_id ??= $this->originAsset->organizational_unit_id;
            $this->form->destination_location_id ??= $this->originAsset->location_id;
        }
    }
}
