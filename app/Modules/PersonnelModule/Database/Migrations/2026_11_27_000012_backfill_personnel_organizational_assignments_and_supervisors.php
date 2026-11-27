<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            ! Schema::hasTable('employees') ||
            ! Schema::hasTable('organizational_units') ||
            ! Schema::hasTable('employee_organizational_assignments') ||
            ! Schema::hasTable('employee_supervisors')
        ) {
            return;
        }

        $unitByDepartmentId = DB::table('organizational_units')
            ->whereNull('deleted_at')
            ->whereRaw("metadata->>'legacy_table' = 'departments'")
            ->get(['id', DB::raw("(metadata->>'legacy_id')::bigint AS legacy_id")])
            ->pluck('id', 'legacy_id');

        $now = now();

        DB::table('employees')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->chunkById(100, function ($employees) use ($unitByDepartmentId, $now): void {
                foreach ($employees as $employee) {
                    $validFrom = $employee->hire_date
                        ? substr((string) $employee->hire_date, 0, 10)
                        : ($employee->created_at ? substr((string) $employee->created_at, 0, 10) : $now->toDateString());

                    $unitId = $employee->department_id !== null
                        ? ($unitByDepartmentId[$employee->department_id] ?? null)
                        : null;

                    if ($unitId !== null) {
                        $hasCurrentUnit = DB::table('employee_organizational_assignments')
                            ->where('employee_id', $employee->id)
                            ->whereNull('valid_until')
                            ->exists();

                        if (! $hasCurrentUnit) {
                            DB::table('employee_organizational_assignments')->insert([
                                'employee_id' => $employee->id,
                                'organizational_unit_id' => $unitId,
                                'valid_from' => $validFrom,
                                'valid_until' => null,
                                'assigned_by' => null,
                                'reason' => 'Migración inicial desde departments (Fase 2)',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    }

                    if ($employee->parent_id !== null && (int) $employee->parent_id !== (int) $employee->id) {
                        $supervisorExists = DB::table('employees')
                            ->where('id', $employee->parent_id)
                            ->whereNull('deleted_at')
                            ->exists();

                        if ($supervisorExists) {
                            $hasCurrentSupervisor = DB::table('employee_supervisors')
                                ->where('employee_id', $employee->id)
                                ->whereNull('valid_until')
                                ->exists();

                            if (! $hasCurrentSupervisor) {
                                DB::table('employee_supervisors')->insert([
                                    'employee_id' => $employee->id,
                                    'supervisor_employee_id' => $employee->parent_id,
                                    'valid_from' => $validFrom,
                                    'valid_until' => null,
                                    'assigned_by' => null,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ]);
                            }
                        }
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasTable('employee_organizational_assignments')) {
            DB::table('employee_organizational_assignments')
                ->where('reason', 'Migración inicial desde departments (Fase 2)')
                ->delete();
        }
    }
};
