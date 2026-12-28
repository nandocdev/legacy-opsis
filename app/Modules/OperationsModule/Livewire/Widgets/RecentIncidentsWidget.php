<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Livewire\Widgets;

use App\Modules\OperationsModule\Actions\JustifyAttendanceIncidentAction;
use App\Modules\OperationsModule\Models\AttendanceIncident;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
class RecentIncidentsWidget extends Component
{
    public function placeholder()
    {
        return <<<'HTML'
        <div class="h-[300px] bg-wfm-soft border border-wfm-hairline rounded-md animate-pulse"></div>
        HTML;
    }

    public function justify(string $id, JustifyAttendanceIncidentAction $action): void
    {
        $incident = AttendanceIncident::findOrFail($id);
        $this->authorize('update', $incident);

        try {
            $action->execute($id);
            \Flux::toast('Incidencia justificada exitosamente.');
        } catch (\Exception $e) {
            \Flux::toast('Error al justificar la incidencia: '.$e->getMessage(), variant: 'danger');
        }
    }

    public function render()
    {
        $incidents = AttendanceIncident::with(['employee', 'type'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn ($incident) => (object) [
                'id' => $incident->id,
                'first_name' => $incident->employee->first_name,
                'last_name' => $incident->employee->last_name,
                'type' => $incident->type->name,
                'created_at' => $incident->created_at->toDateTimeString(),
                'status' => ! empty($incident->admin_comment) ? 'Justificada' : 'Pendiente',
            ])
            ->toArray();

        return view('operations::livewire.widgets.recent-incidents-widget', [
            'recentIncidents' => $incidents,
        ]);
    }
}
