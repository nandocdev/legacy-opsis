<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\AssignAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetDisposalAction;
use App\Modules\InventoryModule\Actions\CreateAssetTransferAction;
use App\Modules\InventoryModule\Actions\SearchAssetsAction;
use App\Modules\InventoryModule\Actions\UpdateAssetAction;
use App\Modules\InventoryModule\DTOs\AssignAssetDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\UpdateAssetDTO;
use App\Modules\InventoryModule\Enums\AssetTransferStatus;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Livewire\Forms\AssetForm;
use App\Modules\InventoryModule\Livewire\Forms\AssignmentForm;
use App\Modules\InventoryModule\Livewire\Forms\DisposalForm;
use App\Modules\InventoryModule\Livewire\Forms\TransferForm;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetBrand;
use App\Modules\InventoryModule\Models\AssetCategory;
use App\Modules\InventoryModule\Models\AssetDisposal;
use App\Modules\InventoryModule\Models\AssetLocation;
use App\Modules\InventoryModule\Models\AssetMovement;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ListAssets extends Component
{
    use WithPagination;

    public string $search = '';

    public ?string $status = null;

    public ?int $category_id = null;

    public ?int $location_id = null;

    public ?Asset $selectedAsset = null;

    public ?int $panelAssetId = null;

    public string $panelTab = 'resumen';

    public AssetForm $assetForm;

    public AssignmentForm $assignmentForm;

    public TransferForm $transferForm;

    public DisposalForm $disposalForm;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryId(): void
    {
        $this->resetPage();
    }

    public function updatingLocationId(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'category_id', 'location_id']);
        $this->resetPage();
    }

    public function selectAsset(int $assetId): void
    {
        $this->authorize('view', Asset::class);
        $this->panelAssetId = $assetId;
        $this->panelTab = 'resumen';
    }

    public function clearSelection(): void
    {
        $this->panelAssetId = null;
        $this->panelTab = 'resumen';
    }

    public function showPanelTab(string $tab): void
    {
        if (in_array($tab, ['resumen', 'historial'], true)) {
            $this->panelTab = $tab;
        }
    }

    public function getPanelAssetProperty(): ?Asset
    {
        if ($this->panelAssetId === null) {
            return null;
        }

        return Asset::query()
            ->with(['category', 'brand', 'location', 'organizationalUnit', 'custodianEmployee', 'custodianUnit'])
            ->find($this->panelAssetId);
    }

    /**
     * @return Collection<int, AssetMovement>
     */
    public function getPanelMovementsProperty(): Collection
    {
        if ($this->panelAssetId === null) {
            return collect();
        }

        return AssetMovement::query()
            ->where('asset_id', $this->panelAssetId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();
    }

    public function updated($name): void
    {
        if ($name === 'assignmentForm.custodian_type') {
            if ($this->assignmentForm->custodian_type === 'employee') {
                $this->assignmentForm->custodian_unit_id = null;
            } else {
                $this->assignmentForm->custodian_employee_id = null;
            }
        }

        if ($name === 'transferForm.destination_custodian_type') {
            if ($this->transferForm->destination_custodian_type === 'employee') {
                $this->transferForm->destination_custodian_unit_id = null;
            } else {
                $this->transferForm->destination_custodian_employee_id = null;
            }
        }
    }

    public function openCreate(): void
    {
        $this->authorize('create', Asset::class);

        $this->assetForm->reset();
        $this->selectedAsset = null;
        $this->dispatch('modal-show', name: 'asset-create');
    }

    public function openEdit(int $assetId): void
    {
        $asset = Asset::query()->findOrFail($assetId);
        $this->authorize('update', $asset);

        $this->selectedAsset = $asset;
        $this->assetForm->reset();
        $this->assetForm->fill([
            'category_id' => $asset->category_id,
            'brand_id' => $asset->brand_id,
            'description' => $asset->description,
            'model' => $asset->model,
            'serial_number' => $asset->serial_number,
            'asset_number' => $asset->asset_number,
            'organizational_unit_id' => $asset->organizational_unit_id,
            'location_id' => $asset->location_id,
            'status' => $asset->status->value,
            'condition' => $asset->condition->value,
            'acquisition_date' => $asset->acquisition_date?->format('Y-m-d'),
            'acquisition_value' => $asset->acquisition_value !== null ? (string) $asset->acquisition_value : null,
            'currency' => $asset->currency,
            'observations' => $asset->observations,
        ]);
        $this->dispatch('modal-show', name: 'asset-edit');
    }

    public function openAssign(int $assetId): void
    {
        $this->authorize('assign', Asset::class);

        $asset = Asset::query()->findOrFail($assetId);
        $this->selectedAsset = $asset;
        $this->assignmentForm->reset();
        $this->assignmentForm->asset_id = $asset->id;
        $this->assignmentForm->organizational_unit_id = $asset->organizational_unit_id;
        $this->assignmentForm->location_id = $asset->location_id;
        $this->dispatch('modal-show', name: 'asset-assign');
    }

    public function openTransfer(int $assetId): void
    {
        $this->authorize('transfer', Asset::class);

        $asset = Asset::query()->with(['custodianEmployee', 'custodianUnit'])->findOrFail($assetId);
        $this->selectedAsset = $asset;
        $this->transferForm->reset();
        $this->transferForm->asset_id = $asset->id;
        $this->transferForm->destination_unit_id = $asset->organizational_unit_id;
        $this->transferForm->destination_location_id = $asset->location_id;
        $this->transferForm->destination_custodian_type = $asset->custodian_type?->value ?? 'employee';
        $this->transferForm->destination_custodian_employee_id = $asset->custodian_employee_id;
        $this->transferForm->destination_custodian_unit_id = $asset->custodian_unit_id;
        $this->dispatch('modal-show', name: 'asset-transfer');
    }

    public function openDispose(int $assetId): void
    {
        $this->authorize('create', AssetDisposal::class);

        $asset = Asset::query()->findOrFail($assetId);
        $this->selectedAsset = $asset;
        $this->disposalForm->reset();
        $this->disposalForm->asset_id = $asset->id;
        $this->dispatch('modal-show', name: 'asset-dispose');
    }

    public function closeModals(): void
    {
        $this->selectedAsset = null;
        $this->dispatch('modal-close', name: 'asset-create');
        $this->dispatch('modal-close', name: 'asset-edit');
        $this->dispatch('modal-close', name: 'asset-assign');
        $this->dispatch('modal-close', name: 'asset-transfer');
        $this->dispatch('modal-close', name: 'asset-dispose');
    }

    public function saveCreate(): void
    {
        $this->authorize('create', Asset::class);

        $this->assetForm->validate();

        try {
            $asset = app(CreateAssetAction::class)->execute(CreateAssetDTO::fromArray([
                'category_id' => $this->assetForm->category_id,
                'brand_id' => $this->assetForm->brand_id,
                'description' => $this->assetForm->description,
                'model' => $this->assetForm->model,
                'serial_number' => $this->assetForm->serial_number,
                'asset_number' => $this->assetForm->asset_number,
                'organizational_unit_id' => $this->assetForm->organizational_unit_id,
                'location_id' => $this->assetForm->location_id,
                'status' => $this->assetForm->status,
                'condition' => $this->assetForm->condition,
                'acquisition_date' => $this->assetForm->acquisition_date,
                'acquisition_value' => $this->assetForm->acquisition_value,
                'currency' => $this->assetForm->currency,
                'observations' => $this->assetForm->observations,
                'created_by' => Auth::id(),
            ]));
        } catch (AssetDomainException $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        session()->flash('success', "Bien {$asset->code} registrado exitosamente.");

        $this->closeModals();
        $this->resetPage();
    }

    public function saveEdit(): void
    {
        abort_if($this->selectedAsset === null, 404);
        $this->authorize('update', $this->selectedAsset);

        $this->assetForm->validate();

        try {
            (new UpdateAssetAction)->execute($this->selectedAsset, UpdateAssetDTO::fromArray([
                'category_id' => $this->assetForm->category_id,
                'brand_id' => $this->assetForm->brand_id,
                'description' => $this->assetForm->description,
                'model' => $this->assetForm->model,
                'serial_number' => $this->assetForm->serial_number,
                'asset_number' => $this->assetForm->asset_number,
                'status' => $this->assetForm->status,
                'condition' => $this->assetForm->condition,
                'acquisition_date' => $this->assetForm->acquisition_date,
                'acquisition_value' => $this->assetForm->acquisition_value,
                'currency' => $this->assetForm->currency,
                'observations' => $this->assetForm->observations,
                'updated_by' => Auth::id(),
            ]));
        } catch (AssetDomainException $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        session()->flash('success', 'Bien actualizado exitosamente.');

        $this->closeModals();
    }

    public function saveAssign(): void
    {
        $this->authorize('assign', Asset::class);

        $this->assignmentForm->validate();

        try {
            (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
                'asset_id' => $this->assignmentForm->asset_id,
                'custodian_type' => $this->assignmentForm->custodian_type,
                'custodian_employee_id' => $this->assignmentForm->custodian_employee_id,
                'custodian_unit_id' => $this->assignmentForm->custodian_unit_id,
                'organizational_unit_id' => $this->assignmentForm->organizational_unit_id,
                'location_id' => $this->assignmentForm->location_id,
                'assigned_by' => Auth::id(),
                'received_by' => $this->assignmentForm->received_by,
                'observations' => $this->assignmentForm->observations,
            ]));
        } catch (AssetDomainException $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        session()->flash('success', 'Asignación registrada exitosamente.');

        $this->closeModals();
    }

    public function saveTransfer(): void
    {
        $this->authorize('transfer', Asset::class);

        $this->transferForm->validate();

        try {
            $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray([
                'asset_id' => $this->transferForm->asset_id,
                'destination_unit_id' => $this->transferForm->destination_unit_id,
                'destination_location_id' => $this->transferForm->destination_location_id,
                'destination_custodian_type' => $this->transferForm->destination_custodian_type,
                'destination_custodian_employee_id' => $this->transferForm->destination_custodian_employee_id,
                'destination_custodian_unit_id' => $this->transferForm->destination_custodian_unit_id,
                'reason' => $this->transferForm->reason,
                'observations' => $this->transferForm->observations,
                'document_file_ids' => $this->transferForm->parsedDocumentFileIds(),
                'requested_by' => Auth::id(),
            ]));
        } catch (AssetDomainException $e) {
            $this->addError('transferForm.asset_id', $e->getMessage());
            session()->flash('error', $e->getMessage());

            return;
        }

        if ($transfer->status === AssetTransferStatus::Executed) {
            session()->flash('success', "Transferencia {$transfer->transfer_number} ejecutada.");
        } else {
            session()->flash('success', "Transferencia {$transfer->transfer_number} registrada, pendiente de aprobación.");
        }

        $this->closeModals();
        $this->resetPage();
    }

    public function saveDispose(): void
    {
        $this->authorize('create', AssetDisposal::class);

        $this->disposalForm->validate();

        try {
            $disposal = (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray([
                'asset_id' => $this->disposalForm->asset_id,
                'reason' => $this->disposalForm->reason,
                'method' => $this->disposalForm->method,
                'justification' => $this->disposalForm->justification,
                'requested_by' => Auth::id(),
                'source_maintenance_id' => $this->disposalForm->source_maintenance_id,
                'source_finding_id' => $this->disposalForm->source_finding_id,
                'observations' => $this->disposalForm->observations,
                'document_file_ids' => $this->disposalForm->parsedDocumentFileIds(),
            ]));
        } catch (AssetDomainException $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        session()->flash('success', "Disposición {$disposal->disposal_number} registrada exitosamente.");

        $this->closeModals();
    }

    public function render()
    {
        $this->authorize('viewAny', Asset::class);

        $assets = (new SearchAssetsAction)->execute([
            'search' => $this->search,
            'status' => $this->status,
            'category_id' => $this->category_id,
            'location_id' => $this->location_id,
        ]);

        return view('inventory::livewire.list-assets', [
            'assets' => $assets,
            'categories' => AssetCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => AssetLocation::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => AssetBrand::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => OrganizationalUnit::query()->where('is_active', true)->orderBy('name')->get(),
            'employees' => DB::table('employees')->where('is_active', true)->whereNull('deleted_at')->orderBy('first_name')->select(['id', 'first_name', 'last_name'])->get(),
        ]);
    }
}
