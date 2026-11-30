<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Actions;

use App\Modules\AnalyticsModule\Models\EmployeeSnapshot;
use Illuminate\Support\Facades\DB;

/**
 * Sincroniza el snapshot organizacional SCD2 con la adscripción vigente.
 *
 * Se invoca desde el listener de eventos de dominio de PersonnelModule
 * (asignación, transferencia, cierre). Idempotente: si la versión vigente
 * ya refleja la unidad actual, no versiona. Nunca infiere unidades ni
 * reescribe historia: solo versiona hacia adelante con fecha de registro.
 */
final class SyncEmployeeSnapshotOnAssignmentAction
{
    public function execute(int $employeeId): void
    {
        DB::transaction(function () use ($employeeId): void {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("SELECT pg_advisory_xact_lock(hashtext('analytics:employee_snapshot:' || ?))", [$employeeId]);
            }

            $current = EmployeeSnapshot::query()
                ->where('employee_id', $employeeId)
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            $assignment = DB::table('employee_organizational_assignments')
                ->where('employee_id', $employeeId)
                ->whereNull('valid_until')
                ->first();

            // Asignación futura: su vigencia aún no comenzó; no versionar.
            if ($assignment !== null && substr((string) $assignment->valid_from, 0, 10) > now()->toDateString()) {
                return;
            }

            $unitId = $assignment !== null ? (int) $assignment->organizational_unit_id : null;

            if ($current !== null && (int) $current->organizational_unit_id === (int) $unitId) {
                return;
            }

            $employee = DB::table('employees')->where('id', $employeeId)->first();
            if ($employee === null || ($employee->deleted_at ?? null) !== null) {
                return;
            }

            $today = now()->startOfDay();

            if ($current !== null) {
                $current->update([
                    'valid_to' => $today->copy()->subDay(),
                    'is_current' => false,
                ]);
            }

            EmployeeSnapshot::query()->create([
                'employee_id' => $employeeId,
                'valid_from' => $today,
                'valid_to' => null,
                'is_current' => true,
                'team_id' => $employee->team_id,
                'department_id' => $employee->department_id,
                'organizational_unit_id' => $unitId,
                'position_id' => $employee->position_id,
                'supervisor_id' => DB::table('employee_supervisors')
                    ->where('employee_id', $employeeId)
                    ->whereNull('valid_until')
                    ->value('supervisor_employee_id'),
                'employment_status_id' => $employee->employment_status_id,
                'is_active' => (bool) ($employee->is_active ?? true),
                'metadata' => [
                    'synced_at' => now()->toISOString(),
                    'sync_reason' => 'assignment_event',
                ],
            ]);
        });
    }
}
