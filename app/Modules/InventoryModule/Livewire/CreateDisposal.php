<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\CreateAssetDisposalAction;
use App\Modules\InventoryModule\Actions\GetAssetDisposalEligibilityAction;
use App\Modules\InventoryModule\DTOs\CreateAssetDisposalDTO;
use App\Modules\InventoryModule\Livewire\Forms\DisposalForm;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetDisposal;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CreateDisposal extends Component
{
    public DisposalForm $form;

    public ?Asset $asset = null;

    /** @var array<string> */
    public array $eligibilityIssues = [];

    public function mount(?int $assetId = null, ?int $sourceMaintenanceId = null, ?int $sourceFindingId = null): void
    {
        $this->authorize('create', AssetDisposal::class);

        if ($assetId !== null) {
            $this->form->asset_id = $assetId;
            $this->loadAsset();
        }

        if ($sourceMaintenanceId !== null) {
            $this->form->source_maintenance_id = $sourceMaintenanceId;
        }

        if ($sourceFindingId !== null) {
            $this->form->source_finding_id = $sourceFindingId;
        }
    }

    public function updatedFormAssetId(): void
    {
        $this->loadAsset();
    }

    public function save(): void
    {
        $this->authorize('create', AssetDisposal::class);

        $this->form->validate();

        $disposal = (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray([
            'asset_id' => $this->form->asset_id,
            'reason' => $this->form->reason,
            'method' => $this->form->method,
            'justification' => $this->form->justification,
            'requested_by' => Auth::id(),
            'source_maintenance_id' => $this->form->source_maintenance_id,
            'source_finding_id' => $this->form->source_finding_id,
            'observations' => $this->form->observations,
            'document_file_ids' => $this->form->parsedDocumentFileIds(),
        ]));

        session()->flash('success', "Disposición {$disposal->disposal_number} registrada exitosamente.");

        $this->redirectRoute('inventory.disposals.show', ['disposal' => $disposal->id], navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.create-disposal', [
            'assets' => Asset::query()
                ->where('status', '!=', 'retired')
                ->orderBy('code')
                ->get(),
        ]);
    }

    private function loadAsset(): void
    {
        $this->asset = $this->form->asset_id !== null
            ? Asset::query()->with(['category', 'location', 'organizationalUnit'])->find($this->form->asset_id)
            : null;

        $this->eligibilityIssues = $this->asset !== null
            ? (new GetAssetDisposalEligibilityAction)->execute((int) $this->asset->id)['issues']
            : [];
    }
}
