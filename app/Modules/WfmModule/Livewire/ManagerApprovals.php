<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\WfmModule\Actions\ApproveLeaveRequestAction;
use App\Modules\WfmModule\Actions\RejectLeaveRequestAction;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ManagerApprovals extends Component
{
    use WithPagination;

    public function approveLeave($leaveId, ApproveLeaveRequestAction $action, WfmOrganizationalScopeService $wfmScope, $comment = 'Aprobado por Jefe Inmediato')
    {
        $manager = Auth::user()->employee;
        if (! $manager) {
            return;
        }

        $managedTeamIds = $manager->getManagedTeamIds();
        $visibleIds = array_values(array_diff(
            $wfmScope->resolveVisibleEmployeeIds((int) Auth::id(), (int) $manager->id, 'schedules.approve_requests'),
            [(int) $manager->id]
        ));

        $leave = LeaveRequest::where('id', $leaveId)
            ->where('status', 'pending')
            ->where(function ($q) use ($visibleIds, $managedTeamIds) {
                $q->whereIn('employee_id', $visibleIds)
                    ->orWhereHas('employee', fn ($sq) => $sq->whereIn('team_id', $managedTeamIds));
            })
            ->firstOrFail();

        $action->execute((int) $leave->id, (int) $manager->user_id, (int) auth()->id(), $comment);

        \Flux::toast('Permiso aprobado correctamente.', variant: 'success');
    }

    public function rejectLeave($leaveId, RejectLeaveRequestAction $action, WfmOrganizationalScopeService $wfmScope, $comment = 'Rechazado por Jefe Inmediato')
    {
        $manager = Auth::user()->employee;
        if (! $manager) {
            return;
        }

        $managedTeamIds = $manager->getManagedTeamIds();
        $visibleIds = array_values(array_diff(
            $wfmScope->resolveVisibleEmployeeIds((int) Auth::id(), (int) $manager->id, 'schedules.approve_requests'),
            [(int) $manager->id]
        ));

        $leave = LeaveRequest::where('id', $leaveId)
            ->where('status', 'pending')
            ->where(function ($q) use ($visibleIds, $managedTeamIds) {
                $q->whereIn('employee_id', $visibleIds)
                    ->orWhereHas('employee', fn ($sq) => $sq->whereIn('team_id', $managedTeamIds));
            })
            ->firstOrFail();

        $action->execute((int) $leave->id, (int) $manager->user_id, (int) auth()->id(), $comment);

        \Flux::toast('Permiso rechazado.');
    }

    public function render(WfmOrganizationalScopeService $wfmScope)
    {
        $manager = Auth::user()->employee;
        $requests = collect();

        if ($manager) {
            $subordinateIds = array_values(array_diff(
                $wfmScope->resolveVisibleEmployeeIds((int) Auth::id(), (int) $manager->id, 'schedules.approve_requests'),
                [(int) $manager->id]
            ));
            $managedTeamIds = $manager->getManagedTeamIds();

            $query = LeaveRequest::with(['employee', 'employee.position', 'employee.team'])
                ->where('status', 'pending');

            if ($manager->hasCoordinatorRights()) {
                // Ve solicitudes de sus subordinados O de cualquier miembro de sus equipos gestionados
                $query->where(function ($q) use ($subordinateIds, $managedTeamIds) {
                    $q->whereIn('employee_id', $subordinateIds)
                        ->orWhereHas('employee', fn ($sq) => $sq->whereIn('team_id', $managedTeamIds));
                });
            } else {
                // Solo ve solicitudes de sus subordinados
                $query->whereIn('employee_id', $subordinateIds);
            }

            $requests = $query->orderBy('start_time', 'asc')->paginate(15);
        }

        return view('wfm::livewire.manager-approvals', [
            'requests' => $requests,
        ])->layout('layouts.app');
    }
}
