<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Models\ShiftSwapApproval;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Modules\WfmModule\Models\TemporalAssignment;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Modules\WfmModule\Events\ShiftSwapRevoked;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class RevokeApprovedSwapAction
{
    /**
     * Revoca un intercambio ya aprobado, restaurando las asignaciones originales.
     *
     * Solo admite swaps totalmente futuros: revocar el pasado corrompería la
     * adherencia ya calculada. Las asignaciones cruzadas deben seguir intactas;
     * si alguien las modificó manualmente después, se aborta con error claro.
     *
     * @throws \RuntimeException
     */
    public function execute(int $requestId, int $revokerUserId, string $reason): ShiftSwapRequest
    {
        return DB::transaction(function () use ($requestId, $revokerUserId, $reason) {
            $request = ShiftSwapRequest::where('id', $requestId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($request->status !== 'approved') {
                throw new \RuntimeException('Solo se puede revocar un intercambio en estado aprobado.');
            }

            $startDate = $request->start_date->copy()->startOfDay();
            $endDate = ($request->end_date ? $request->end_date->copy() : $request->start_date->copy())->endOfDay();

            if ($startDate->lte(Carbon::now()->startOfDay())) {
                throw new \RuntimeException('No se puede revocar un intercambio ya iniciado o ejecutado. Corrija la planificación manualmente.');
            }

            $requesterEmployeeId = (int) (Employee::where('user_id', (int) $request->requester_id)->value('id') ?? 0);
            $recipientEmployeeId = (int) (Employee::where('user_id', (int) $request->recipient_id)->value('id') ?? 0);

            if ($requesterEmployeeId === 0 || $recipientEmployeeId === 0) {
                throw new \RuntimeException('Los participantes del intercambio no tienen perfil de empleado asociado.');
            }

            $revertedDays = 0;
            $currentDate = $startDate->copy();
            $requesterSnapshot = $request->requester_assignment_snapshot;
            $recipientSnapshot = $request->recipient_assignment_snapshot;

            while ($currentDate->lte($endDate)) {
                $dateStr = $currentDate->toDateString();
                $this->revertDay($request, $requesterEmployeeId, $requesterSnapshot, $recipientSnapshot['schedule_id'] ?? null, $dateStr);
                $this->revertDay($request, $recipientEmployeeId, $recipientSnapshot, $requesterSnapshot['schedule_id'] ?? null, $dateStr);
                $revertedDays++;
                $currentDate = $currentDate->addDay();
            }

            if ($revertedDays === 0) {
                throw new \RuntimeException('El intercambio no tiene días por revertir.');
            }

            // Eliminar asignaciones temporales cruzadas generadas por este swap.
            TemporalAssignment::where('source_type', 'shift_swap')
                ->where('source_id', $request->id)
                ->delete();

            ShiftSwapApproval::create([
                'shift_swap_request_id' => $request->id,
                'approver_id' => $revokerUserId,
                'status' => 'revoked',
                'comment' => $reason,
            ]);

            $request->update(['status' => 'revoked']);

            ShiftSwapRevoked::dispatch($request, $revokerUserId, $reason);

            return $request;
        });
    }

    /**
     * Revierte un día: la asignación cruzada (is_replaced=false + swap_request_id)
     * pasa a reemplazada y la original vuelve a ser la activa.
     *
     * @throws \RuntimeException si el estado actual no coincide con lo aplicado.
     */
    private function revertDay(ShiftSwapRequest $request, int $employeeId, ?array $originalSnapshot, $expectedScheduleId, string $date): void
    {
        $dayOfWeek = Carbon::parse($date)->dayOfWeekIso;

        $crossed = WeeklyScheduleAssignment::where('employee_id', $employeeId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_replaced', false)
            ->whereHas('weeklySchedule', function ($q) use ($date) {
                $q->where('week_start_date', '<=', $date)
                    ->where('week_end_date', '>=', $date);
            })
            ->lockForUpdate()
            ->first();

        if (! $crossed
            || (int) ($crossed->swap_request_id ?? 0) !== (int) $request->id
            || ($expectedScheduleId !== null && (int) $crossed->schedule_id !== (int) $expectedScheduleId)
        ) {
            throw new \RuntimeException(
                "No se puede revocar: la asignación actual del empleado #{$employeeId} para el {$date} ya no corresponde a este intercambio (posible edición manual posterior)."
            );
        }

        $original = WeeklyScheduleAssignment::withoutGlobalScopes()
            ->where('employee_id', $employeeId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_replaced', true)
            ->whereHas('weeklySchedule', function ($q) use ($date) {
                $q->where('week_start_date', '<=', $date)
                    ->where('week_end_date', '>=', $date);
            })
            ->when($originalSnapshot, fn ($q) => $q->where('schedule_id', $originalSnapshot['schedule_id'] ?? null))
            ->lockForUpdate()
            ->first();

        if (! $original) {
            throw new \RuntimeException(
                "No se puede revocar: no se encontró la asignación original del empleado #{$employeeId} para el {$date} (posible edición manual posterior)."
            );
        }

        $crossed->update(['is_replaced' => true, 'replaced_at' => now()]);
        $original->update(['is_replaced' => false, 'replaced_at' => null]);
    }
}
