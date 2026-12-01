<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\CreateAssetAuditAction;
use App\Modules\InventoryModule\Actions\SearchAssetAuditsAction;
use App\Modules\InventoryModule\DTOs\CreateAssetAuditDTO;
use App\Modules\InventoryModule\Exceptions\AssetDomainException;
use App\Modules\InventoryModule\Livewire\Forms\AuditForm;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class ListAudits extends Component
{
    use WithPagination;

    public AuditForm $form;

    public bool $showCreateModal = false;

    public string $search = '';

    public string $status = '';

    public string $scope = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingScope(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'scope']);
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->authorize('create', AssetAudit::class);
        $this->form->reset();
        $this->resetValidation();
        $this->showCreateModal = true;
    }

    public function saveAudit(): void
    {
        $this->authorize('create', AssetAudit::class);

        $this->form->validate();

        $scopeAssetIds = null;
        if ($this->form->scope_type === 'selection') {
            $scopeAssetIds = $this->resolveAssetIds($this->form->parsedAssetCodes());
        }

        $audit = null;
        try {
            $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray([
                'name' => $this->form->name,
                'description' => $this->form->description,
                'scope_type' => $this->form->scope_type,
                'scope_unit_id' => $this->form->scope_unit_id,
                'scope_location_id' => $this->form->scope_location_id,
                'scope_asset_ids' => $scopeAssetIds,
                'scheduled_at' => $this->form->scheduled_at,
                'responsible_user_id' => $this->form->responsible_user_id,
                'observations' => $this->form->observations,
                'created_by' => Auth::id(),
            ]));
        } catch (AssetDomainException $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        session()->flash('success', "Auditoría {$audit->audit_number} registrada exitosamente.");

        $this->showCreateModal = false;

        $this->redirectRoute('inventory.audits.show', ['audit' => $audit->id], navigate: true);
    }

    /** @param array<string> $codes @return array<int> */
    private function resolveAssetIds(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        $found = Asset::query()->whereIn('code', $codes)->pluck('id', 'code')->toArray();

        $missing = array_diff($codes, array_keys($found));
        if ($missing !== []) {
            throw ValidationException::withMessages([
                'form.asset_codes' => 'Códigos no encontrados: '.implode(', ', array_slice($missing, 0, 5)),
            ]);
        }

        return array_values($found);
    }

    public function render()
    {
        $this->authorize('viewAny', AssetAudit::class);

        return view('inventory::livewire.list-audits', [
            'audits' => (new SearchAssetAuditsAction)->execute([
                'search' => $this->search,
                'status' => $this->status,
                'scope_type' => $this->scope,
            ]),
            'units' => DB::table('organizational_units')->orderBy('name')->select(['id', 'name'])->get(),
            'locations' => DB::table('asset_locations')->where('is_active', true)->orderBy('name')->select(['id', 'name'])->get(),
            'users' => DB::table('users')->orderBy('name')->select(['id', 'name'])->get(),
        ]);
    }
}
