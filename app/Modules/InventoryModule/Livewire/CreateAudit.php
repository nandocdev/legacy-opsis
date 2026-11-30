<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire;

use App\Modules\InventoryModule\Actions\CreateAssetAuditAction;
use App\Modules\InventoryModule\DTOs\CreateAssetAuditDTO;
use App\Modules\InventoryModule\Livewire\Forms\AuditForm;
use App\Modules\InventoryModule\Models\Asset;
use App\Modules\InventoryModule\Models\AssetAudit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class CreateAudit extends Component
{
    public AuditForm $form;

    public function mount(): void
    {
        $this->authorize('create', AssetAudit::class);
    }

    public function save(): void
    {
        $this->authorize('create', AssetAudit::class);

        $this->form->validate();

        $scopeAssetIds = null;
        if ($this->form->scope_type === 'selection') {
            $scopeAssetIds = $this->resolveAssetIds($this->form->parsedAssetCodes());
        }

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

        session()->flash('success', "Auditoría {$audit->audit_number} registrada exitosamente.");

        $this->redirectRoute('inventory.audits.show', ['audit' => $audit->id], navigate: true);
    }

    public function render()
    {
        return view('inventory::livewire.create-audit', [
            'units' => DB::table('organizational_units')->orderBy('name')->select(['id', 'name'])->get(),
            'locations' => DB::table('asset_locations')->where('is_active', true)->orderBy('name')->select(['id', 'name'])->get(),
            'users' => DB::table('users')->orderBy('name')->select(['id', 'name'])->get(),
        ]);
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
}
