<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\GetAssetAuditItemsAction;
use App\Modules\InventoryModule\Actions\RegisterAssetAuditFindingAction;
use App\Modules\InventoryModule\Actions\SearchAssetAuditsAction;
use App\Modules\InventoryModule\Actions\VerifyAssetAuditItemAction;
use App\Modules\InventoryModule\DTOs\RegisterAssetAuditFindingDTO;
use App\Modules\InventoryModule\DTOs\VerifyAssetAuditItemDTO;
use App\Modules\InventoryModule\Livewire\Forms\FindingForm;
use App\Modules\InventoryModule\Livewire\Forms\VerifyItemForm;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ExecuteAudit extends Component
{
    use WithPagination;

    public AssetAudit $audit;

    public object $detail;

    public string $search = '';

    public string $filter = 'pending';

    public ?int $verifyingItemId = null;

    public VerifyItemForm $verifyForm;

    public FindingForm $findingForm;

    public function mount(AssetAudit $audit): void
    {
        $this->authorize('verify', AssetAudit::class);

        $detail = (new SearchAssetAuditsAction)->find((int) $audit->id);
        abort_if($detail === null, 404);

        $this->audit = $audit;
        $this->detail = $detail;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    public function openVerify(int $itemId): void
    {
        $this->verifyingItemId = $itemId;
        $this->verifyForm->reset();
    }

    public function verify(): void
    {
        $this->authorize('verify', AssetAudit::class);
        abort_if($this->verifyingItemId === null, 400);
        $this->verifyForm->validate();

        (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray([
            'item_id' => $this->verifyingItemId,
            'verified_by' => Auth::id(),
            'not_found' => $this->verifyForm->not_found,
            'requires_review' => $this->verifyForm->requires_review,
            'observed_code' => $this->verifyForm->observed_code,
            'observed_serial_number' => $this->verifyForm->observed_serial_number,
            'observed_description' => $this->verifyForm->observed_description,
            'observed_location_id' => $this->verifyForm->observed_location_id,
            'observed_custodian_employee_id' => $this->verifyForm->observed_custodian_employee_id,
            'observed_custodian_unit_id' => $this->verifyForm->observed_custodian_unit_id,
            'observed_condition' => $this->verifyForm->observed_condition,
            'observations' => $this->verifyForm->observations,
            'correction_reason' => $this->verifyForm->correction_reason,
            'document_file_ids' => $this->verifyForm->parsedDocumentFileIds(),
        ]));

        session()->flash('success', 'Verificación registrada.');
        $this->verifyingItemId = null;
        $this->resetPage();
    }

    public function registerFinding(): void
    {
        $this->authorize('registerFinding', AssetAudit::class);
        $this->findingForm->validate();

        (new RegisterAssetAuditFindingAction)->execute(RegisterAssetAuditFindingDTO::fromArray([
            'audit_id' => $this->audit->id,
            'finding_type' => $this->findingForm->finding_type,
            'registered_by' => Auth::id(),
            'observed_code' => $this->findingForm->observed_code,
            'observed_serial_number' => $this->findingForm->observed_serial_number,
            'observed_description' => $this->findingForm->observed_description,
            'observed_location_id' => $this->findingForm->observed_location_id,
            'observed_custodian_employee_id' => $this->findingForm->observed_custodian_employee_id,
            'observed_custodian_unit_id' => $this->findingForm->observed_custodian_unit_id,
            'observed_condition' => $this->findingForm->observed_condition,
            'observations' => $this->findingForm->observations,
            'document_file_ids' => $this->findingForm->parsedDocumentFileIds(),
        ]));

        session()->flash('success', 'Hallazgo registrado.');
        $this->findingForm->reset();
        $this->resetPage();
    }

    public function render()
    {
        $filters = ['search' => $this->search];
        if ($this->filter === 'pending') {
            $filters['only_pending'] = true;
        } elseif ($this->filter === 'discrepancies') {
            $filters['only_discrepancies'] = true;
        }

        return view('inventory::livewire.execute-audit', [
            'audit' => $this->audit,
            'items' => (new GetAssetAuditItemsAction)->execute((int) $this->audit->id, $filters),
            'locations' => DB::table('asset_locations')->where('is_active', true)->orderBy('name')->select(['id', 'name'])->get(),
            'employees' => DB::table('employees')->where('is_active', true)->whereNull('deleted_at')->orderBy('first_name')->select(['id', 'first_name', 'last_name'])->get(),
            'units' => DB::table('organizational_units')->orderBy('name')->select(['id', 'name'])->get(),
        ]);
    }
}
