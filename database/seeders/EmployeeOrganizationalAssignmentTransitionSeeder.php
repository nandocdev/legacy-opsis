<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmployeeOrganizationalAssignmentTransitionSeeder extends Seeder
{
    /**
     * @return array{
     *     assign_units: list<array{employee_id: int, employee_number: string, unit_id: int, valid_from: string}>,
     *     assign_supervisors: list<array{employee_id: int, employee_number: string, supervisor_employee_id: int, valid_from: string}>,
     *     preserved_units: int,
     *     preserved_supervisors: int,
     *     pending: list<array{employee_id: int, employee_number: string, reason: string}>
     * }
     */
    public function diagnose(): array
    {
        $report = [
            'assign_units' => [],
            'assign_supervisors' => [],
            'preserved_units' => 0,
            'preserved_supervisors' => 0,
            'pending' => [],
        ];

        if (
            ! Schema::hasTable('employees') ||
            ! Schema::hasTable('employee_organizational_assignments') ||
            ! Schema::hasTable('employee_supervisors')
        ) {
            return $report;
        }

        $unitLookup = app(OrganizationalUnitLookupInterface::class);
        $unitByDepId = DB::table('organizational_units')
            ->whereNull('deleted_at')
            ->whereRaw("metadata->>'legacy_table' = 'departments'")
            ->get(['id', DB::raw("(metadata->>'legacy_id')::bigint AS legacy_id")])
            ->pluck('id', 'legacy_id')
            ->all();

        $activeUnitEmployees = DB::table('employee_organizational_assignments')
            ->whereNull('valid_until')
            ->pluck('employee_id')
            ->flip()
            ->all();

        $activeSupEmployees = DB::table('employee_supervisors')
            ->whereNull('valid_until')
            ->pluck('employee_id')
            ->flip()
            ->all();

        $employees = DB::table('employees')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'employee_number', 'department_id', 'parent_id', 'hire_date', 'created_at', 'is_active']);

        $activeEmployeeIds = $employees->where('is_active', true)->pluck('id')->flip()->all();

        foreach ($employees as $emp) {
            $empId = (int) $emp->id;
            $validFrom = $emp->hire_date
                ? substr((string) $emp->hire_date, 0, 10)
                : ($emp->created_at ? substr((string) $emp->created_at, 0, 10) : now()->toDateString());

            // 1. Asignación organizacional
            if (isset($activeUnitEmployees[$empId])) {
                $report['preserved_units']++;
            } elseif ($emp->department_id === null) {
                $report['pending'][] = [
                    'employee_id' => $empId,
                    'employee_number' => (string) $emp->employee_number,
                    'reason' => 'Sin asignación vigente y sin department_id para inferir unidad organizacional.',
                ];
            } else {
                $unitId = $unitByDepId[$emp->department_id] ?? null;
                if ($unitId === null || ! $unitLookup->existsActive((int) $unitId)) {
                    $report['pending'][] = [
                        'employee_id' => $empId,
                        'employee_number' => (string) $emp->employee_number,
                        'reason' => "Unidad destino inexistente o inactiva para department_id={$emp->department_id}.",
                    ];
                } else {
                    $report['assign_units'][] = [
                        'employee_id' => $empId,
                        'employee_number' => (string) $emp->employee_number,
                        'unit_id' => (int) $unitId,
                        'valid_from' => $validFrom,
                    ];
                }
            }

            // 2. Supervisión
            if (isset($activeSupEmployees[$empId])) {
                $report['preserved_supervisors']++;
            } elseif ($emp->parent_id !== null) {
                $supId = (int) $emp->parent_id;
                if ($supId === $empId || ! isset($activeEmployeeIds[$supId])) {
                    $report['pending'][] = [
                        'employee_id' => $empId,
                        'employee_number' => (string) $emp->employee_number,
                        'reason' => "Supervisor legacy parent_id={$supId} inválido o inactivo.",
                    ];
                } else {
                    $report['assign_supervisors'][] = [
                        'employee_id' => $empId,
                        'employee_number' => (string) $emp->employee_number,
                        'supervisor_employee_id' => $supId,
                        'valid_from' => $validFrom,
                    ];
                }
            }
        }

        return $report;
    }

    /**
     * @return array{
     *     created_units: int,
     *     created_supervisors: int,
     *     preserved_units: int,
     *     preserved_supervisors: int,
     *     pending: list<array{employee_id: int, employee_number: string, reason: string}>
     * }
     */
    public function run(): array
    {
        $diagnosis = $this->diagnose();
        $createdUnits = 0;
        $createdSupervisors = 0;

        $assignUnit = app(AssignEmployeeToOrganizationalUnitAction::class);
        $assignSup = app(AssignEmployeeSupervisorAction::class);

        foreach ($diagnosis['assign_units'] as $item) {
            DB::transaction(function () use ($assignUnit, $item, &$createdUnits): void {
                $assignUnit->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
                    'employee_id' => $item['employee_id'],
                    'organizational_unit_id' => $item['unit_id'],
                    'valid_from' => $item['valid_from'],
                    'reason' => 'Normalización transicional desde departments',
                ]));
                $createdUnits++;
            });
        }

        foreach ($diagnosis['assign_supervisors'] as $item) {
            try {
                DB::transaction(function () use ($assignSup, $item, &$createdSupervisors): void {
                    $assignSup->execute(AssignEmployeeSupervisorDTO::fromArray([
                        'employee_id' => $item['employee_id'],
                        'supervisor_employee_id' => $item['supervisor_employee_id'],
                        'valid_from' => $item['valid_from'],
                    ]));
                    $createdSupervisors++;
                });
            } catch (\Throwable $e) {
                $diagnosis['pending'][] = [
                    'employee_id' => $item['employee_id'],
                    'employee_number' => $item['employee_number'],
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return [
            'created_units' => $createdUnits,
            'created_supervisors' => $createdSupervisors,
            'preserved_units' => $diagnosis['preserved_units'],
            'preserved_supervisors' => $diagnosis['preserved_supervisors'],
            'pending' => $diagnosis['pending'],
        ];
    }
}
