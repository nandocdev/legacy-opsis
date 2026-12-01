<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\CreateAssetMaintenanceAction;
use App\Modules\InventoryModule\DTOs\CreateAssetMaintenanceDTO;
use App\Modules\InventoryModule\Livewire\Forms\MaintenanceForm;
use App\Modules\InventoryModule\Models\Asset;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CreateMaintenance extends Component
{
    public MaintenanceForm $form;

    public function mount(): void
    {
        $this->authorize('maintenance', Asset::class);
    }

    public function save(): void
    {
        $this->authorize('maintenance', Asset::class);

        $this->form->validate();

        $maintenance = (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray([
            'asset_id' => $this->form->asset_id,
            'maintenance_type' => $this->form->maintenance_type,
            'problem_description' => $this->form->problem_description,
            'requested_by' => Auth::id(),
            'priority' => $this->form->priority,
            'scheduled_at' => $this->form->scheduled_at,
            'estimated_cost' => $this->form->estimated_cost,
            'currency' => $this->form->currency,
            'observations' => $this->form->observations,
            'document_file_ids' => $this->form->parsedDocumentFileIds(),
        ]));

        session()->flash('success', "Mantenimiento {$maintenance->maintenance_number} registrado exitosamente.");

        $this->redirectRoute('inventory.maintenance.show', ['maintenance' => $maintenance->id], navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.create-maintenance', [
            'assets' => Asset::query()
                ->whereNotIn('status', ['retired', 'lost'])
                ->orderBy('code')
                ->get(),
        ]);
    }
}
