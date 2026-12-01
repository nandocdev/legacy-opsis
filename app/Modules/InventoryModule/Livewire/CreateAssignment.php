<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\AssignAssetAction;
use App\Modules\InventoryModule\DTOs\AssignAssetDTO;
use App\Modules\InventoryModule\Livewire\Forms\AssignmentForm;
use App\Modules\InventoryModule\Models\Asset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class CreateAssignment extends Component
{
    public AssignmentForm $form;

    public function mount(?int $assetId = null): void
    {
        $this->authorize('assign', Asset::class);

        if ($assetId !== null) {
            $this->form->asset_id = $assetId;
            $asset = Asset::query()->find($assetId);
            if ($asset !== null) {
                $this->form->organizational_unit_id = $asset->organizational_unit_id;
                $this->form->location_id = $asset->location_id;
            }
        }
    }

    public function updatedFormAssetId(int $value): void
    {
        $asset = Asset::query()->find($value);
        if ($asset !== null) {
            $this->form->organizational_unit_id = $asset->organizational_unit_id;
            $this->form->location_id = $asset->location_id;
        }
    }

    public function updatedFormCustodianType(string $value): void
    {
        if ($value === 'employee') {
            $this->form->custodian_unit_id = null;
        } else {
            $this->form->custodian_employee_id = null;
        }
    }

    public function save(): void
    {
        $this->authorize('assign', Asset::class);

        $this->form->validate();

        $assignment = (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
            'asset_id' => $this->form->asset_id,
            'custodian_type' => $this->form->custodian_type,
            'custodian_employee_id' => $this->form->custodian_employee_id,
            'custodian_unit_id' => $this->form->custodian_unit_id,
            'organizational_unit_id' => $this->form->organizational_unit_id,
            'location_id' => $this->form->location_id,
            'assigned_by' => Auth::id(),
            'received_by' => $this->form->received_by,
            'observations' => $this->form->observations,
        ]));

        session()->flash('success', 'Asignación registrada exitosamente.');

        $this->redirectRoute('inventory.assignments.show', ['assignment' => $assignment->id], navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.create-assignment', [
            'assets' => Asset::query()->where('status', 'available')->orderBy('code')->get(),
            'employees' => DB::table('employees')->where('is_active', true)->whereNull('deleted_at')->orderBy('first_name')->select(['id', 'first_name', 'last_name'])->get(),
            'units' => DB::table('organizational_units')->orderBy('name')->select(['id', 'name'])->get(),
            'locations' => DB::table('asset_locations')->where('is_active', true)->orderBy('name')->select(['id', 'name'])->get(),
        ]);
    }
}
