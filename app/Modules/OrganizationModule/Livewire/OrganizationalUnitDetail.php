<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Livewire;

use App\Modules\OrganizationModule\Actions\ActivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\DeactivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Queries\GetOrganizationalHeadcountQuery;
use App\Modules\OrganizationModule\Queries\GetOrganizationalUnitDetailQuery;
use Livewire\Component;

class OrganizationalUnitDetail extends Component
{
    public int $unitId;

    public string $errorMessage = '';

    public function mount(int $unit): void
    {
        $model = OrganizationalUnit::query()->findOrFail($unit);
        $this->authorize('view', $model);
        $this->unitId = $model->id;
    }

    public function activate(ActivateOrganizationalUnitAction $action): void
    {
        $model = OrganizationalUnit::query()->findOrFail($this->unitId);
        $this->authorize('update', $model);
        $this->errorMessage = '';

        try {
            $action->execute($this->unitId);
            session()->flash('success', 'Unidad activada exitosamente.');
        } catch (OrganizationalUnitHierarchyException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function deactivate(DeactivateOrganizationalUnitAction $action): void
    {
        $model = OrganizationalUnit::query()->findOrFail($this->unitId);
        $this->authorize('update', $model);
        $this->errorMessage = '';

        try {
            $action->execute($this->unitId);
            session()->flash('success', 'Unidad desactivada exitosamente.');
        } catch (OrganizationalUnitHierarchyException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(
        GetOrganizationalUnitDetailQuery $detailQuery,
        GetOrganizationalHeadcountQuery $headcountQuery,
    ) {
        $detail = $detailQuery->execute($this->unitId);
        abort_if($detail === null, 404);

        return view('organization::livewire.organizational-unit-detail', [
            'detail' => $detail,
            'headcount' => $headcountQuery->execute($this->unitId),
        ]);
    }
}
