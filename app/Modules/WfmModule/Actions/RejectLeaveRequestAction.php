<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\LeaveRequestApproval;
use App\Modules\WfmModule\Events\LeaveRequestDecision;
use Illuminate\Support\Facades\DB;

final class RejectLeaveRequestAction
{
    /**
     * Rechaza una solicitud de permiso de forma transaccional.
     */
    public function execute(int $leaveId, int $approverId, int $userId, string $comment = 'Rechazado por Jefe Inmediato'): LeaveRequest
    {
        $leave = DB::transaction(function () use ($leaveId, $approverId, $comment): LeaveRequest {
            $leave = LeaveRequest::where('id', $leaveId)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->firstOrFail();

            LeaveRequestApproval::create([
                'leave_request_id' => $leave->id,
                'approver_id' => $approverId,
                'status' => 'rejected',
                'comment' => $comment,
                'step_order' => 1,
            ]);

            $leave->update(['status' => 'rejected']);

            return $leave;
        });

        LeaveRequestDecision::dispatch($leave, 'rejected', $userId, $comment);

        return $leave;
    }
}
