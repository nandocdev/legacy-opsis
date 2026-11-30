<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Livewire;

use App\Modules\OrganizationModule\Actions\UpdatePositionAction;
use App\Modules\OrganizationModule\DTOs\PositionDTO;
use App\Modules\OrganizationModule\Livewire\Forms\PositionForm;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\Position;
use Livewire\Component;

class EditPosition extends Component
{
    public PositionForm $form;

    public Position $position;

    public function mount(Position $position): void
    {
        $this->authorize('update', $position);
        $this->position = $position;

        $this->form->fill([
            'positionId' => $position->id,
            'name' => $position->name,
            'position_code' => $position->position_code,
            'description' => $position->description,
            'organizational_unit_id' => $position->organizational_unit_id,
            'department_id' => $position->department_id,
            'is_active' => (bool) $position->is_active,
            'salary' => $position->salary,
        ]);
    }

    public function save()
    {
        $this->authorize('update', $this->position);

        $this->form->validate();

        $dto = PositionDTO::fromArray([
            'organizational_unit_id' => $this->form->organizational_unit_id,
            'department_id' => $this->form->department_id,
            'name' => $this->form->name,
            'position_code' => $this->form->position_code,
            'description' => $this->form->description,
            'is_active' => $this->form->is_active,
            'salary' => $this->form->salary,
        ]);

        $action = new UpdatePositionAction;
        $this->position = $action->execute($this->position, $dto);

        session()->flash('success', 'Posición actualizada exitosamente.');

        $this->dispatch('positionUpdated', positionId: $this->position->id);

        return $this->redirect(route('organization.positions.show', $this->position));
    }

    public function getOrganizationalUnitsProperty()
    {
        return OrganizationalUnit::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function render()
    {
        return view('organization::livewire.edit-position')
            ->layout('layouts.app');
    }
}
