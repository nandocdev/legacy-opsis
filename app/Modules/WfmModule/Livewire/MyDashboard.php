<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\WfmModule\Actions\GetMyDashboardAction;
use App\Modules\WfmModule\DTOs\MyDashboardDTO;
use Illuminate\View\View;
use Livewire\Component;

class MyDashboard extends Component
{
    public array $dashboard = [];

    public function mount(GetMyDashboardAction $action): void
    {
        $employee = auth()->user()?->employee;

        $this->dashboard = $employee
            ? $action->execute($employee, 30)->toArray()
            : MyDashboardDTO::empty()->toArray();
    }

    public function render(): View
    {
        return view('wfm::livewire.my-dashboard', [
            'dashboard' => $this->dashboard,
        ])->layout('layouts.app', ['title' => 'Mi Dashboard']);
    }
}
